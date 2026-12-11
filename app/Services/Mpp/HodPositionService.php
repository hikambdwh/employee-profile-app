<?php

namespace App\Services\Mpp;

use App\Models\Mpp\Batch;
use App\Models\Mpp\ChangeLog;
use App\Models\Mpp\HodAssignment;
use App\Models\Mpp\Position;
use App\Models\Mpp\Submission;
use App\Models\Mpp\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HodPositionService
{
    public function assertVisible(Batch $batch, int $userId): void
    {
        abort_unless($batch->status === Batch::HOD_UPDATE && $batch->published_at
            && $batch->assignments()->where('user_id', $userId)->exists()
            && UserRole::where('user_id', $userId)->where('role', UserRole::HOD)->exists(), 404);
    }

    public function canEdit(Batch $batch, int $userId): bool
    {
        return $batch->status === Batch::HOD_UPDATE && $batch->published_at && !$batch->closed_at
            && $batch->submissions()->where('user_id', $userId)
                ->whereIn('status', [Submission::PENDING, Submission::IN_PROGRESS])->exists();
    }

    private function lockBatch(Batch $batch, int $userId): Batch
    {
        $batch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
        $this->assertVisible($batch, $userId);
        abort_unless($this->canEdit($batch, $userId), 409, 'Your planning is locked or unavailable.');
        return $batch;
    }

    public function assignment(Batch $batch, int $userId, int $id): HodAssignment
    {
        return $batch->assignments()->where('user_id', $userId)
            ->whereIn('scope_type', ['HO', 'STORE'])->findOrFail($id);
    }

    public function position(Batch $batch, int $userId, int $id): Position
    {
        return Position::query()->forHod($userId, $batch->id)->findOrFail($id);
    }

    public function revision(Position $position): string
    {
        $values = $position->getRawOriginal();
        ksort($values);
        return hash('sha256', serialize($values));
    }

    private function ensureSharedScopeOpen(Batch $batch, string $type, string $name): void
    {
        // Until the shared submission workflow is implemented, never mutate a scope
        // that another member has already submitted.
        $members = $batch->assignments()->where('scope_type', $type)
            ->whereRaw('UPPER(TRIM(division)) = ?', [mb_strtoupper(trim($name))])->select('user_id');
        abort_if($batch->submissions()->whereIn('user_id', $members)
            ->where('status', Submission::SUBMITTED)->exists(), 409, 'This shared group contains a submitted plan.');
    }

    private function lockPosition(Batch $batch, int $userId, int $id, string $revision): Position
    {
        $position = Position::query()->forHod($userId, $batch->id)->lockForUpdate()->findOrFail($id);
        abort_unless(hash_equals($this->revision($position), $revision), 409,
            'This position has changed. Return to the position list and open it again before saving.');
        $this->ensureSharedScopeOpen($batch, $position->position_type,
            $position->position_type === 'HO' ? $position->division : (string) $position->brand);
        return $position;
    }

    private function identity(array $data): array
    {
        $vacant = $data['holder_status'] === 'vacant';
        $name = trim((string) ($data['employee_name'] ?? ''));
        if (!$vacant && ($name === '' || mb_strtoupper($name) === 'VACANT')) {
            throw ValidationException::withMessages(['employee_name' => 'Enter a name for a filled position or choose VACANT.']);
        }
        if ($vacant && (!empty($data['employee_id']) || !empty($data['join_date']))) {
            throw ValidationException::withMessages(['employee_id' => 'A vacant position must not have NIP or join date.']);
        }
        return [
            'employee_name' => $vacant ? 'VACANT' : $name,
            'employee_id' => $vacant ? null : ($data['employee_id'] ?? null),
            'join_date' => $vacant ? null : ($data['join_date'] ?? null),
            'is_vacant' => $vacant,
        ];
    }

    private function months(array $data): array
    {
        $result = [];
        foreach (Position::MONTHS as $month) {
            $result[$month] = match ($data[$month] ?? null) {
                'Y' => true, 'N' => false, null, '' => null,
                default => throw ValidationException::withMessages([$month => 'Choose Y, N or blank.']),
            };
        }
        return $result;
    }

    private function log(Batch $batch, Position $position, int $userId, string $action, ?array $old, ?array $new, ?string $reason): void
    {
        ChangeLog::create([
            'batch_id' => $batch->id, 'position_key' => $position->position_key,
            'action' => $action, 'old_values' => $old, 'new_values' => $new,
            'reason' => $reason, 'performed_by' => $userId,
        ]);
        $batch->submissions()->where('user_id', $userId)->where('status', Submission::PENDING)
            ->update(['status' => Submission::IN_PROGRESS]);
    }

    public function add(Batch $batch, int $userId, array $data): Position
    {
        return DB::transaction(function () use ($batch, $userId, $data) {
            $batch = $this->lockBatch($batch, $userId);
            $assignment = $this->assignment($batch, $userId, (int) $data['assignment_id']);
            $type = $assignment->scope_type;
            $name = $assignment->division;
            $this->ensureSharedScopeOpen($batch, $type, $name);
            $identity = $this->identity($data);
            $fields = $type === 'HO'
                ? ['job_code', 'cost_center', 'pnl_mapping', 'department', 'brand', 'job_grade', 'reporting_manager', 'job_title', 'remarks']
                : ['division', 'store_code', 'store_status', 'mall', 'employee_status', 'job_title', 'remarks'];
            $details = array_intersect_key($data, array_flip($fields));

            if ($type === 'HO') {
                $code = trim((string) ($details['job_code'] ?? ''));
                if ($code === '') {
                    throw ValidationException::withMessages(['job_code' => 'Job code is required for a new HO position.']);
                }
                if ($batch->positions()->where('position_type', 'HO')
                    ->whereRaw('UPPER(TRIM(job_code)) = ?', [mb_strtoupper($code)])->exists()) {
                    throw ValidationException::withMessages(['job_code' => 'This job code already exists in this batch.']);
                }
                $details['job_code'] = $code;
                $details['division'] = $name;
                $details['employment_type'] = $identity['is_vacant'] ? 'Vacant' : 'Existing';
            } else {
                foreach (['division', 'store_code', 'job_title'] as $field) {
                    if (trim((string) ($details[$field] ?? '')) === '') {
                        throw ValidationException::withMessages([$field => 'Required for a new Store position.']);
                    }
                }
                $details['brand'] = $name;
                $details['division'] = mb_strtoupper(trim($details['division']));
            }

            $position = Position::create(array_merge($details, $identity, $this->months($data), [
                'batch_id' => $batch->id, 'position_key' => (string) Str::uuid(),
                'position_type' => $type, 'created_by' => $userId,
            ]));
            $position->refresh();
            $this->log($batch, $position, $userId, 'ADD', null, $position->getRawOriginal(), $data['reason'] ?? null);
            return $position;
        }, 3);
    }

    public function change(Batch $batch, int $userId, int $id, array $data, string $action): bool
    {
        return DB::transaction(function () use ($batch, $userId, $id, $data, $action) {
            $batch = $this->lockBatch($batch, $userId);
            $position = $this->lockPosition($batch, $userId, $id, $data['revision']);
            $before = $position->getRawOriginal();
            if ($action === 'REPLACE') {
                $changes = $this->identity($data);
                if ($position->position_type === 'HO' && $position->is_vacant !== $changes['is_vacant']) {
                    $changes['employment_type'] = $changes['is_vacant'] ? 'Vacant' : 'Existing';
                }
            } elseif ($action === 'UPDATE_MONTHLY') {
                $changes = $this->months($data);
            } else {
                throw new \InvalidArgumentException('Unknown MPP action.');
            }
            $position->fill($changes);
            if (!$position->isDirty()) {
                return false;
            }
            $changedFields = array_keys($position->getDirty());
            $position->updated_by = $userId;
            $position->save();
            $position->refresh();
            $keys = array_flip(array_merge($changedFields, ['position_type', 'division', 'brand']));
            $this->log($batch, $position, $userId, $action, array_intersect_key($before, $keys),
                array_intersect_key($position->getRawOriginal(), $keys), $data['reason'] ?? null);
            return true;
        }, 3);
    }

    public function delete(Batch $batch, int $userId, int $id, array $data): void
    {
        DB::transaction(function () use ($batch, $userId, $id, $data) {
            $batch = $this->lockBatch($batch, $userId);
            $position = $this->lockPosition($batch, $userId, $id, $data['revision']);
            $this->log($batch, $position, $userId, 'DELETE', $position->getRawOriginal(), null, $data['reason']);
            $position->delete();
        }, 3);
    }
}

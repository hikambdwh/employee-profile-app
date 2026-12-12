<?php

namespace App\Services\Mpp;

use App\Models\Mpp\Batch;
use App\Models\Mpp\HodAssignment;
use App\Models\Mpp\ScopeSubmissionEvent;
use App\Models\Mpp\Submission;
use App\Models\Mpp\UserRole;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ScopeSubmissionService
{
    public static function key(string $type, string $name): string
    {
        return PreparationService::key($type, $name);
    }

    public function latest(Batch $batch, string $type, string $name): ?ScopeSubmissionEvent
    {
        return ScopeSubmissionEvent::query()->where('batch_id', $batch->id)
            ->where('scope_type', $type)->where('scope_name', mb_strtoupper(trim($name)))
            ->latest('id')->first();
    }

    public function latestByGroup(Batch $batch): Collection
    {
        $ids = ScopeSubmissionEvent::query()->where('batch_id', $batch->id)
            ->selectRaw('MAX(id)')->groupBy('scope_type', 'scope_name');

        return ScopeSubmissionEvent::query()->whereIn('id', $ids)
            ->with('actor:id,name')->get()
            ->keyBy(fn ($event) => self::key($event->scope_type, $event->scope_name));
    }

    public function isLocked(Batch $batch, string $type, string $name): bool
    {
        return $this->latest($batch, $type, $name)?->action === ScopeSubmissionEvent::SUBMITTED;
    }

    public function openAssignments(Batch $batch, int $userId): Collection
    {
        $latest = $this->latestByGroup($batch);
        return $batch->assignments()->where('user_id', $userId)
            ->whereIn('scope_type', ['HO', 'STORE'])->orderBy('scope_type')->orderBy('division')
            ->get()->reject(fn ($a) => $latest->get(self::key($a->scope_type, $a->division))?->action === ScopeSubmissionEvent::SUBMITTED)->values();
    }

    public function groups(Batch $batch, ?int $userId = null): Collection
    {
        $query = $batch->assignments()->with('user:id,name')->orderBy('scope_type')->orderBy('division');
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }
        $latest = $this->latestByGroup($batch);
        return $query->get()->groupBy(fn ($a) => self::key($a->scope_type, $a->division))
            ->map(function ($members, $key) use ($latest) {
                $assignment = $members->first();
                $event = $latest->get($key);
                return [
                    'assignment' => $assignment,
                    'members' => $members,
                    'event' => $event,
                    'locked' => $event?->action === ScopeSubmissionEvent::SUBMITTED,
                ];
            });
    }

    private function lockBatch(Batch $batch): Batch
    {
        $batch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
        abort_unless($batch->status === Batch::HOD_UPDATE && $batch->published_at && !$batch->closed_at,
            409, 'This batch is not open for HOD submissions.');
        return $batch;
    }

    private function record(Batch $batch, HodAssignment $assignment, int $userId, string $action, ?string $reason): ScopeSubmissionEvent
    {
        $type = $assignment->scope_type;
        $name = mb_strtoupper(trim($assignment->division));
        $counts = $batch->positions()->inPlanningScope($type, $name)
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN december = 1 THEN 1 ELSE 0 END) as december')->toBase()->first();

        return ScopeSubmissionEvent::create([
            'batch_id' => $batch->id, 'scope_type' => $type, 'scope_name' => $name,
            'action' => $action, 'performed_by' => $userId, 'reason' => $reason,
            'position_count' => (int) $counts->total, 'december_headcount' => (int) $counts->december,
        ]);
    }

    private function syncMembers(Batch $batch, ScopeSubmissionEvent $event): void
    {
        // Existing per-user submissions become a derived progress summary only.
        // Actor identity belongs to the event, not to these summary rows.
        $members = $batch->assignments()->where('scope_type', $event->scope_type)
            ->whereRaw('UPPER(TRIM(division)) = ?', [$event->scope_name])->pluck('user_id')->unique();
        $latest = $this->latestByGroup($batch);

        foreach ($members as $userId) {
            $assignments = $batch->assignments()->where('user_id', $userId)->get();
            $allLocked = $assignments->isNotEmpty() && $assignments->every(fn ($a) =>
                $latest->get(self::key($a->scope_type, $a->division))?->action === ScopeSubmissionEvent::SUBMITTED);
            $values = [
                'status' => $allLocked ? Submission::SUBMITTED : Submission::IN_PROGRESS,
                'submitted_at' => $allLocked ? $event->created_at : null,
            ];
            if ($event->action === ScopeSubmissionEvent::REOPENED) {
                $values['reopened_at'] = $event->created_at;
                $values['reopened_by'] = $event->performed_by;
            }
            Submission::updateOrCreate(['batch_id' => $batch->id, 'user_id' => $userId], $values);
        }
    }

    public function submit(Batch $batch, int $userId, int $assignmentId, int $expectedEventId, ?string $reason): ScopeSubmissionEvent
    {
        return DB::transaction(function () use ($batch, $userId, $assignmentId, $expectedEventId, $reason) {
            $batch = $this->lockBatch($batch);
            abort_unless(UserRole::where('user_id', $userId)->where('role', UserRole::HOD)->exists(), 403);
            $assignment = $batch->assignments()->where('user_id', $userId)
                ->whereIn('scope_type', ['HO', 'STORE'])->findOrFail($assignmentId);
            $latest = $this->latest($batch, $assignment->scope_type, $assignment->division);
            abort_unless((int) ($latest?->id ?? 0) === $expectedEventId
                && $latest?->action !== ScopeSubmissionEvent::SUBMITTED, 409, 'Group status changed. Reload before submitting.');
            $event = $this->record($batch, $assignment, $userId, ScopeSubmissionEvent::SUBMITTED, $reason);
            $this->syncMembers($batch, $event);
            return $event;
        }, 3);
    }

    public function submitAll(Batch $batch, int $userId, array $expected): int
    {
        return DB::transaction(function () use ($batch, $userId, $expected) {
            $batch = $this->lockBatch($batch);
            app(HodPositionService::class)->assertVisible($batch, $userId);
            $open = $this->groups($batch, $userId)->where('locked', false);
            abort_unless($open->isNotEmpty() && $open->count() === count($expected), 409, 'Assignments changed. Reload before submitting.');
            foreach ($open as $group) {
                $id = $group['assignment']->id;
                abort_unless(isset($expected[$id]), 409, 'Assignments changed. Reload before submitting.');
                $this->submit($batch, $userId, $id, (int) $expected[$id], null);
            }
            return $open->count();
        }, 3);
    }

    public function reopen(Batch $batch, int $userId, int $assignmentId, int $expectedEventId, string $reason): ScopeSubmissionEvent
    {
        return DB::transaction(function () use ($batch, $userId, $assignmentId, $expectedEventId, $reason) {
            $batch = $this->lockBatch($batch);
            abort_unless(UserRole::where('user_id', $userId)->where('role', UserRole::HROD)->exists(), 403);
            $assignment = $batch->assignments()->whereIn('scope_type', ['HO', 'STORE'])->findOrFail($assignmentId);
            $latest = $this->latest($batch, $assignment->scope_type, $assignment->division);
            abort_unless($latest?->id === $expectedEventId
                && $latest?->action === ScopeSubmissionEvent::SUBMITTED, 409, 'Group status changed. Reload before reopening.');
            $event = $this->record($batch, $assignment, $userId, ScopeSubmissionEvent::REOPENED, $reason);
            $this->syncMembers($batch, $event);
            return $event;
        }, 3);
    }
}

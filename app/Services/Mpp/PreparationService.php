<?php

namespace App\Services\Mpp;

use App\Models\Mpp\BaselinePosition;
use App\Models\Mpp\Batch;
use App\Models\Mpp\HodAssignment;
use App\Models\Mpp\Position;
use App\Models\Mpp\Submission;
use App\Models\Mpp\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PreparationService
{
    public function editable(Batch $batch): bool
    {
        return !$batch->published_at
            && in_array($batch->status, [Batch::DRAFT, Batch::HROD_PREPARATION], true);
    }

    public function divisions(Batch $batch): array
    {
        return $batch->positions()->select('division')->distinct()->orderBy('division')->pluck('division')->all();
    }

    private function requirePreparation(Batch $batch): void
    {
        abort_unless($this->editable($batch), 409, 'Batch is no longer in preparation.');
        if (!$batch->imports()->where('status', 'SUCCESS')->exists() || !$batch->positions()->exists()) {
            $this->fail('Confirm the Excel import before preparing HOD assignments.');
        }
        if ($batch->baselinePositions()->exists() || $batch->submissions()->exists()) {
            $this->fail('Existing baseline or submission records prevent preparation changes.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['assignments' => $message]);
    }

    private function eligible(array $ids): bool
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        return UserRole::query()->where('role', UserRole::HOD)->whereIn('user_id', $ids)
            ->distinct()->count('user_id') === count($ids);
    }

    public function save(Batch $batch, array $rows): void
    {
        DB::transaction(function () use ($batch, $rows) {
            $batch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
            $this->requirePreparation($batch);
            $divisions = $this->divisions($batch);
            $map = [];
            foreach ($rows as $row) {
                $division = $row['division'];
                if (!in_array($division, $divisions, true) || array_key_exists($division, $map)) {
                    $this->fail('Invalid or repeated division. Reload the assignment page.');
                }
                $map[$division] = isset($row['user_id']) ? (int) $row['user_id'] : null;
            }
            if (count($map) !== count($divisions)) {
                $this->fail('The imported division list changed. Reload the page.');
            }
            $ids = array_values(array_filter($map, fn ($id) => $id !== null));
            if (!$this->eligible($ids)) {
                $this->fail('Every selected user must have the MPP HOD role.');
            }

            foreach ($map as $division => $userId) {
                $assignment = $batch->assignments()->where('division', $division)->first();
                if ($userId === null) {
                    if ($assignment) {
                        $batch->positions()->where('hod_assignment_id', $assignment->id)->update(['hod_assignment_id' => null]);
                        $assignment->delete();
                    }
                    continue;
                }
                $assignment = HodAssignment::updateOrCreate(
                    ['batch_id' => $batch->id, 'division' => $division],
                    ['user_id' => $userId]
                );
                $batch->positions()->where('division', $division)->update(['hod_assignment_id' => $assignment->id]);
            }
        });
    }

    public function publish(Batch $batch): int
    {
        return DB::transaction(function () use ($batch) {
            $batch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
            $this->requirePreparation($batch);
            $divisions = $this->divisions($batch);
            $assignments = $batch->assignments()->get()->keyBy('division');

            if (count($divisions) !== $assignments->count()
                || collect($divisions)->contains(fn ($division) => !$assignments->has($division))) {
                $this->fail('Every imported division must have exactly one HOD before publication.');
            }
            $userIds = $assignments->pluck('user_id')->unique()->values()->all();
            if (!$this->eligible($userIds)) {
                $this->fail('A selected HOD no longer has the required role. Review assignments.');
            }

            $now = now();
            $count = $batch->positions()->count();
            $fields = (new BaselinePosition())->getFillable();
            DB::table('mpp_baseline_positions')->insertUsing(
                [...$fields, 'created_at'],
                DB::table('mpp_positions')->where('batch_id', $batch->id)
                    ->select($fields)->selectRaw('? as created_at', [$now->toDateTimeString()])
            );

            foreach ($assignments as $assignment) {
                $batch->positions()->where('division', $assignment->division)
                    ->update(['hod_assignment_id' => $assignment->id]);
            }

            DB::table('mpp_positions')->where('batch_id', $batch->id)
                ->update([
                    'baseline_position_id' => DB::table('mpp_baseline_positions')
                        ->select('id')
                        ->whereColumn('mpp_baseline_positions.batch_id', 'mpp_positions.batch_id')
                        ->whereColumn('mpp_baseline_positions.position_key', 'mpp_positions.position_key'),
                    'updated_at' => $now,
                ]);

            if ($batch->baselinePositions()->count() !== $count
                || $batch->positions()->whereNull('baseline_position_id')->exists()
                || $batch->positions()->whereNull('hod_assignment_id')->exists()) {
                $this->fail('Snapshot or assignment verification failed. No data was published.');
            }

            foreach ($userIds as $userId) {
                Submission::create([
                    'batch_id' => $batch->id, 'user_id' => $userId,
                    'status' => Submission::PENDING,
                ]);
            }

            $batch->update(['status' => Batch::HOD_UPDATE, 'published_at' => $now]);

            return $count;
        });
    }
}

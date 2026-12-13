<?php

namespace App\Services\Mpp;

use App\Models\Mpp\BaselinePosition;
use App\Models\Mpp\Batch;
use App\Models\Mpp\HodAssignment;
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

    public static function key(string $type, string $name): string
    {
        return $type.'|'.mb_strtoupper(trim($name));
    }

    public function scopes(Batch $batch): array
    {
        $scopes = [];
        // HO-MPP column I: Division; STORE DETAILS-MPP column B: Brand.
        // Never include HO brand values in the Store assignment catalog.
        foreach (['HO' => 'division', 'STORE' => 'brand'] as $type => $column) {
            $expression = "UPPER(TRIM(COALESCE({$column}, '')))";
            $rows = $batch->positions()->where('position_type', $type)
                ->selectRaw("{$expression} as scope_name, COUNT(*) as total, SUM(CASE WHEN december = 1 THEN 1 ELSE 0 END) as december_count")
                ->groupByRaw($expression)->orderBy('scope_name')->get();
            foreach ($rows as $row) {
                $name = (string) $row->scope_name;
                $scopes[self::key($type, $name)] = [
                    'type' => $type, 'name' => $name, 'total' => (int) $row->total,
                    'december' => (int) $row->december_count,
                ];
            }
        }
        return $scopes;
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
            $scopes = $this->scopes($batch);
            $map = [];
            foreach ($rows as $row) {
                $key = self::key($row['scope_type'], $row['scope_name']);
                if (!isset($scopes[$key]) || array_key_exists($key, $map)) {
                    $this->fail('Invalid or repeated scope. Reload the assignment page.');
                }
                $map[$key] = array_values(array_unique(array_map('intval', $row['user_ids'] ?? [])));
            }
            // Missing names cannot grant access; they will block publication.
            $assignable = array_filter($scopes, fn ($scope) => $scope['name'] !== '');
            if (count($map) !== count($assignable) || array_diff_key($map, $assignable)) {
                $this->fail('The imported scope list changed. Reload the page.');
            }
            $ids = array_merge([], ...array_values($map));
            if (!$this->eligible($ids)) {
                $this->fail('Every selected user must have the MPP HOD role.');
            }

            // Rebuild only the unpublished membership list. Positions are not copied or removed.
            $batch->positions()->whereNotNull('hod_assignment_id')->update(['hod_assignment_id' => null]);
            $batch->assignments()->delete();
            foreach ($map as $key => $userIds) {
                foreach ($userIds as $userId) {
                    HodAssignment::create([
                        'batch_id' => $batch->id, 'scope_type' => $scopes[$key]['type'],
                        'division' => $scopes[$key]['name'], 'user_id' => $userId,
                    ]);
                }
            }
        }, 3);
    }

    public function publish(Batch $batch): int
    {
        return DB::transaction(function () use ($batch) {
            $batch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
            $this->requirePreparation($batch);
            $scopes = $this->scopes($batch);
            $assignments = $batch->assignments()->get();
            $groups = $assignments->groupBy(fn ($a) => self::key($a->scope_type, $a->division));

            if (array_sum(array_column($scopes, 'total')) !== $batch->positions()->count()) {
                $this->fail('Unsupported position type found.');
            }
            foreach ($scopes as $key => $scope) {
                if ($scope['name'] === '') {
                    $this->fail('A position has a missing HO division or Store brand. Correct its source data before publishing.');
                }
                if (!$groups->has($key)) {
                    $this->fail('Assign at least one HOD to every HO division and Store brand before publication.');
                }
            }
            if ($groups->count() !== count($scopes)) {
                $this->fail('Unexpected assignments exist. Review and save the current scope list.');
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

            // Laravel 10 update() cannot accept a Query Builder as a scalar value.
            // This fixed correlated SQL expression matches the same batch and UUID.
            DB::table('mpp_positions')->where('batch_id', $batch->id)->update([
                'baseline_position_id' => DB::raw('(SELECT mpp_baseline_positions.id FROM mpp_baseline_positions WHERE mpp_baseline_positions.batch_id = mpp_positions.batch_id AND mpp_baseline_positions.position_key = mpp_positions.position_key)'),
                'hod_assignment_id' => null,
                'updated_at' => $now,
            ]);
            if ($batch->baselinePositions()->count() !== $count
                || $batch->positions()->whereNull('baseline_position_id')->exists()) {
                $this->fail('Snapshot verification failed. No data was published.');
            }

            foreach ($userIds as $userId) {
                Submission::create([
                    'batch_id' => $batch->id, 'user_id' => $userId, 'status' => Submission::PENDING,
                ]);
            }
            $batch->update(['status' => Batch::HOD_UPDATE, 'published_at' => $now]);

            return $count;
        }, 3);
    }
}

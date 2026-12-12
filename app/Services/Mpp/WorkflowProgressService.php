<?php

namespace App\Services\Mpp;

use App\Models\Mpp\Batch;
use App\Models\Mpp\ScopeSubmissionEvent;
use Illuminate\Support\Facades\DB;

class WorkflowProgressService
{
    public function resolve(?Batch $batch): array
    {
        if (!$batch) {
            return array_fill(0, 4, 'No planning batch available');
        }
        if ($batch->closed_at && $batch->status !== 'COMPLETED') {
            return array_fill(0, 4, 'Batch closed');
        }
        $unavailable = array_fill(0, 4, 'Workflow status unavailable');
        $hasBaseline = $batch->baselinePositions()->exists();
        if (!$batch->published_at) {
            $preparing = in_array($batch->status, [Batch::DRAFT, Batch::HROD_PREPARATION], true);
            return $preparing && !$hasBaseline ? ['active', 'upcoming', 'locked', 'locked'] : $unavailable;
        }
        if (!$hasBaseline) {
            return $unavailable;
        }

        // Future status values are presentation-only. No stage transitions are performed here.
        return match ($batch->status) {
            Batch::HOD_UPDATE => $this->hodProgress($batch) ?? $unavailable,
            'CB_UPDATE' => ['completed', 'completed', 'active', 'locked'],
            'FINANCE_VERIFICATION' => ['completed', 'completed', 'completed', 'active'],
            'COMPLETED' => array_fill(0, 4, 'completed'),
            default => $unavailable,
        };
    }

    private function hodProgress(Batch $batch): ?array
    {
        $groups = $batch->assignments()->selectRaw('DISTINCT scope_type, UPPER(TRIM(division)) AS name');
        $latest = ScopeSubmissionEvent::query()->where('batch_id', $batch->id)
            ->selectRaw('scope_type, UPPER(TRIM(scope_name)) AS name, MAX(id) AS event_id')
            ->groupBy('scope_type')->groupByRaw('UPPER(TRIM(scope_name))');

        $counts = DB::query()->fromSub($groups, 'g')
            ->leftJoinSub($latest, 'last_event', function ($join) {
                $join->on('g.scope_type', '=', 'last_event.scope_type')->on('g.name', '=', 'last_event.name');
            })
            ->leftJoin('mpp_scope_submission_events as e', 'e.id', '=', 'last_event.event_id')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("COUNT(CASE WHEN g.scope_type IN ('HO', 'STORE') AND g.name <> ''
                AND (e.id IS NULL OR e.action IN (?, ?)) THEN 1 END) AS valid_groups",
                [ScopeSubmissionEvent::SUBMITTED, ScopeSubmissionEvent::REOPENED])
            ->selectRaw('COUNT(CASE WHEN e.action = ? THEN 1 END) AS submitted', [ScopeSubmissionEvent::SUBMITTED])
            ->selectRaw('COUNT(CASE WHEN e.action = ? THEN 1 END) AS reopened', [ScopeSubmissionEvent::REOPENED])
            ->first();

        if ((int) $counts->total === 0 || (int) $counts->valid_groups !== (int) $counts->total) {
            return null;
        }
        if ((int) $counts->submitted === (int) $counts->total) {
            return ['completed', 'review', 'awaiting', 'locked'];
        }
        return ['completed', $counts->reopened > 0 ? 'reopened' : 'active', 'locked', 'locked'];
    }
}

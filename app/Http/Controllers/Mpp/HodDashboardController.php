<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use App\Models\Mpp\Batch;
use App\Models\Mpp\Position;
use App\Services\Mpp\HodPositionService;
use App\Services\Mpp\ScopeSubmissionService;
use App\Services\Mpp\PositionRegister;
use Illuminate\Http\Request;

class HodDashboardController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $batches = Batch::query()->where('status', Batch::HOD_UPDATE)
            ->whereNotNull('published_at')
            ->whereHas('assignments', fn ($q) => $q->where('user_id', $userId))
            ->with(['assignments' => fn ($q) => $q->where('user_id', $userId)->orderBy('scope_type')->orderBy('division')])
            ->latest('id')->paginate(15);

        foreach ($batches as $batch) {
            $batch->visible_position_count = Position::query()->forHod($userId, $batch->id)->count();
        }

        return view('mpp.hod.index', compact('batches'));
    }

    public function show(Request $request, Batch $batch, HodPositionService $service)
    {
        $userId = $request->user()->id;
        abort_unless($batch->status === Batch::HOD_UPDATE && $batch->published_at
            && $batch->assignments()->where('user_id', $userId)->exists(), 404);
        $filters = $request->validate([
            'type' => ['nullable', 'in:HO,STORE'], 'assignment' => ['nullable', 'integer', 'min:1'],
            'division' => ['nullable', 'string', 'max:150'],
        ]);
        $assignments = $batch->assignments()->where('user_id', $userId)->orderBy('scope_type')->orderBy('division')->get();
        $query = Position::query()->forHod($userId, $batch->id);
        if (!empty($filters['assignment'])) {
            $assignment = $assignments->firstWhere('id', (int) $filters['assignment']);
            abort_unless($assignment, 404);
            $query->inPlanningScope($assignment->scope_type, $assignment->division);
        }
        // Legacy division links can only filter HO; never use them to grant Store access.
        if (!empty($filters['division'])) {
            $assignment = $assignments->first(fn ($a) => $a->scope_type === 'HO' && mb_strtoupper(trim($a->division)) === mb_strtoupper(trim($filters['division'])));
            abort_unless($assignment, 404);
            $query->inPlanningScope('HO', $assignment->division);
        }
        $stats = (clone $query)->selectRaw('COUNT(*) as total, SUM(CASE WHEN is_vacant = 1 THEN 1 ELSE 0 END) as vacant, SUM(CASE WHEN december = 1 THEN 1 ELSE 0 END) as december')->toBase()->first();
        $register = PositionRegister::read($query, $request, $assignment->scope_type ?? null);
        $canEdit = $service->canEdit($batch, $userId);
        $groups = app(ScopeSubmissionService::class)->groups($batch, $userId);
        $openKeys = $groups->reject(fn ($group) => $group['locked'])->keys();
        $canAdd = $canEdit && (empty($filters['assignment']) || $openKeys->containsStrict(
            ScopeSubmissionService::key($assignments->firstWhere('id', (int) $filters['assignment'])->scope_type,
                $assignments->firstWhere('id', (int) $filters['assignment'])->division)));
        $canSubmit = !$batch->closed_at;
        $section = $request->validate(['section' => ['nullable', 'in:positions,submission,activity']])['section'] ?? 'positions';
        $events = null;
        if ($section === 'activity') {
            $events = \App\Models\Mpp\ScopeSubmissionEvent::where('batch_id', $batch->id)
                ->whereExists(function ($membership) use ($userId) {
                    $membership->selectRaw('1')->from('mpp_hod_assignments as a')
                        ->whereColumn('a.batch_id', 'mpp_scope_submission_events.batch_id')
                        ->whereColumn('a.scope_type', 'mpp_scope_submission_events.scope_type')
                        ->whereRaw('UPPER(TRIM(a.division)) = UPPER(TRIM(mpp_scope_submission_events.scope_name))')
                        ->where('a.user_id', $userId);
                })->with('actor:id,name')->latest('id')->paginate(25)->withQueryString();
        }

        return view('mpp.hod.positions', $register + compact('batch', 'assignments', 'filters', 'stats', 'canEdit', 'groups', 'openKeys', 'canAdd', 'canSubmit', 'section', 'events'));
    }
}

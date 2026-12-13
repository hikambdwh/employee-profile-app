<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use App\Models\Mpp\Batch;
use App\Models\Mpp\ScopeSubmissionEvent;
use App\Services\Mpp\HodPositionService;
use App\Services\Mpp\ScopeSubmissionService;
use Illuminate\Http\Request;

class ScopeSubmissionController extends Controller
{
    public function index(Batch $batch, ScopeSubmissionService $service)
    {
        abort_unless($batch->published_at, 404);
        $groups = $service->groups($batch);
        $events = ScopeSubmissionEvent::where('batch_id', $batch->id)->with('actor:id,name')
            ->latest('id')->paginate(25)->withQueryString();
        $canReopen = $batch->status === Batch::HOD_UPDATE && !$batch->closed_at;
        return view('mpp.batches.submissions', compact('batch', 'groups', 'events', 'canReopen'));
    }

    public function submit(Request $request, Batch $batch, int $assignment, ScopeSubmissionService $service)
    {
        app(HodPositionService::class)->assertVisible($batch, $request->user()->id);
        $data = $request->validate([
            'expected_event_id' => ['required', 'integer', 'min:0'],
            'acknowledge' => ['accepted'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $event = $service->submit($batch, $request->user()->id, $assignment, (int) $data['expected_event_id'], $data['reason'] ?? null);
        return redirect()->route('mpp.hod.batches.show', [$batch, 'assignment' => $assignment, 'section' => 'submission'])
            ->with('success', $event->scope_name.' submitted. All HODs sharing this group now have read-only access.');
    }

    public function submitAll(Request $request, Batch $batch, ScopeSubmissionService $service)
    {
        $data = $request->validate([
            'expected' => ['required', 'array'],
            'expected.*' => ['required', 'integer', 'min:0'],
            'acknowledge' => ['accepted'],
        ]);
        $count = $service->submitAll($batch, $request->user()->id, $data['expected']);
        return redirect()->route('mpp.hod.batches.show', [$batch, 'section' => 'submission'])
            ->with('success', "$count divisions/brands submitted.");
    }

    public function reopen(Request $request, Batch $batch, int $assignment, ScopeSubmissionService $service)
    {
        $data = $request->validate([
            'expected_event_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $event = $service->reopen($batch, $request->user()->id, $assignment, (int) $data['expected_event_id'], $data['reason']);
        return redirect()->route('mpp.batches.submissions', $batch)->with('success', $event->scope_name.' reopened.');
    }
}

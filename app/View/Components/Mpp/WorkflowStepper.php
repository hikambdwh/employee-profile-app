<?php

namespace App\View\Components\Mpp;

use App\Models\Mpp\Batch;
use App\Services\Mpp\WorkflowProgressService;
use Illuminate\View\Component;

class WorkflowStepper extends Component
{
    public function __construct(private WorkflowProgressService $workflow, public ?Batch $batch = null)
    {
    }

    public function render()
    {
        $choices = collect();
        $batch = $this->batch;
        if (!$batch) {
            $choices = Batch::query()->latest('id')->get(['id', 'name', 'year']);
            $id = request()->query('workflow_batch', session('mpp.workflow_batch'));
            if (request()->has('workflow_batch')) {
                abort_unless(is_scalar($id) && ctype_digit((string) $id) && $choices->contains('id', $id), 404);
            }
            $selected = $choices->firstWhere('id', $id) ?? $choices->first();
            $batch = $selected ? Batch::find($selected->id, ['id','name','year','status','published_at','closed_at']) : null;
        }
        if ($batch) {
            session(['mpp.workflow_batch' => $batch->id]);
        }
        return view('components.mpp.workflow-stepper', [
            'selected' => $batch, 'choices' => $choices, 'states' => $this->workflow->resolve($batch),
        ]);
    }
}

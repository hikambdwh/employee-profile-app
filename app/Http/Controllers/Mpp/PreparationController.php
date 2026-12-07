<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use App\Models\Mpp\Batch;
use App\Models\Mpp\UserRole;
use App\Models\User;
use App\Services\Mpp\PreparationService;
use Illuminate\Http\Request;

class PreparationController extends Controller
{
    public function index(Batch $batch, PreparationService $service)
    {
        $assignments = $batch->assignments()->with('user')->get()->keyBy('division');
        $divisions = $service->divisions($batch);
        // After publication, retain the original assignment list even if all working positions in a division are removed.
        if ($batch->published_at) {
            $divisions = $assignments->keys()->sort()->values()->all();
        }
        $users = User::query()->whereIn('id', UserRole::query()->select('user_id')->where('role', UserRole::HOD))
            ->orderBy('name')->get(['id', 'name', 'employee_id']);
        $counts = $batch->positions()->selectRaw('division, COUNT(*) as total, SUM(CASE WHEN december = 1 THEN 1 ELSE 0 END) as december_count')
            ->groupBy('division')->get()->keyBy('division');
        $sourceHods = $batch->positions()->whereNotNull('hod_name')->select('division', 'hod_name')->distinct()->get()->groupBy('division');
        $editable = $service->editable($batch) && $batch->imports()->where('status', 'SUCCESS')->exists() && count($divisions) > 0;
        $ready = $editable && count($divisions) === $assignments->count()
            && collect($divisions)->every(fn ($division) => $assignments->has($division) && $users->contains('id', $assignments[$division]->user_id));

        return view('mpp.assignments.index', compact('batch', 'assignments', 'divisions', 'users', 'counts', 'sourceHods', 'editable', 'ready'));
    }

    public function save(Request $request, Batch $batch, PreparationService $service)
    {
        $data = $request->validate([
            'assignments' => ['required', 'array', 'max:500'],
            'assignments.*.division' => ['required', 'string', 'max:150', 'distinct'],
            'assignments.*.user_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $service->save($batch, $data['assignments']);

        return redirect()->route('mpp.assignments.index', $batch)->with('success', 'HOD assignments saved.');
    }

    public function publish(Request $request, Batch $batch, PreparationService $service)
    {
        $request->validate(['acknowledge' => ['accepted']]);
        $count = $service->publish($batch);

        return redirect()->route('mpp.batches.show', $batch)
            ->with('success', "Batch published. {$count} baseline positions saved; HODs can now access their assigned divisions.");
    }
}

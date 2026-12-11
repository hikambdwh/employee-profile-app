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
        $assignments = $batch->assignments()->with('user')->get()
            ->groupBy(fn ($a) => PreparationService::key($a->scope_type, $a->division));
        $scopes = $service->scopes($batch);
        if ($batch->published_at) {
            foreach ($assignments as $key => $group) {
                $a = $group->first();
                $scopes[$key] ??= ['type' => $a->scope_type, 'name' => $a->division, 'total' => 0, 'december' => 0];
            }
        }
        $users = User::query()->whereIn('id', UserRole::query()->select('user_id')->where('role', UserRole::HOD))
            ->orderBy('name')->get(['id', 'name', 'employee_id']);
        $sourceHods = $batch->positions()->where('position_type', 'HO')->whereNotNull('hod_name')
            ->select('division', 'hod_name')->distinct()->get()
            ->groupBy(fn ($p) => PreparationService::key('HO', $p->division));
        $editable = $service->editable($batch) && $batch->imports()->where('status', 'SUCCESS')->exists() && count($scopes) > 0;
        $covered = collect($scopes)->filter(fn ($scope, $key) => $scope['name'] !== ''
            && $assignments->has($key) && $assignments[$key]->every(fn ($a) => $users->contains('id', $a->user_id)))->count();
        $ready = $editable && count($scopes) === $covered && $assignments->count() === $covered;

        return view('mpp.assignments.index', compact('batch', 'assignments', 'scopes', 'users', 'sourceHods', 'editable', 'ready', 'covered'));
    }

    public function save(Request $request, Batch $batch, PreparationService $service)
    {
        $data = $request->validate([
            'assignments' => ['required', 'array', 'max:500'],
            'assignments.*.scope_type' => ['required', 'in:HO,STORE'],
            'assignments.*.scope_name' => ['required', 'string', 'max:150'],
            'assignments.*.user_ids' => ['sometimes', 'array', 'max:100'],
            'assignments.*.user_ids.*' => ['required', 'integer', 'min:1'],
        ]);
        $service->save($batch, $data['assignments']);

        return redirect()->route('mpp.assignments.index', $batch)->with('success', 'HOD assignments saved.');
    }

    public function publish(Request $request, Batch $batch, PreparationService $service)
    {
        $request->validate(['acknowledge' => ['accepted']]);
        $count = $service->publish($batch);

        return redirect()->route('mpp.batches.show', $batch)
            ->with('success', "Batch published. {$count} baseline positions saved; HODs can now access their assigned HO divisions and Store brands.");
    }
}

<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use App\Models\Mpp\Batch;
use App\Models\Mpp\Position;
use Illuminate\Http\Request;

class HodDashboardController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $batches = Batch::query()->where('status', Batch::HOD_UPDATE)
            ->whereNotNull('published_at')
            ->whereHas('assignments', fn ($q) => $q->where('user_id', $userId))
            ->with(['assignments' => fn ($q) => $q->where('user_id', $userId)])
            ->latest('id')->paginate(15);

        foreach ($batches as $batch) {
            $batch->visible_position_count = Position::query()
                ->forHod($userId, $batch->id)->count();
        }

        return view('mpp.hod.index', compact('batches'));
    }
}

<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use App\Models\Mpp\Batch;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->can('manage-mpp')) {
            return redirect()->route('mpp.hod.index', $request->only('workflow_batch'));
        }

        $stats = [
            'Total batches' => Batch::count(),
            'Preparation' => Batch::whereIn('status', [Batch::DRAFT, Batch::HROD_PREPARATION])->count(),
            'HOD update' => Batch::where('status', Batch::HOD_UPDATE)->count(),
        ];
        $batches = Batch::query()->latest('id')->limit(5)->get();

        return view('mpp.dashboard', compact('stats', 'batches'));
    }
}

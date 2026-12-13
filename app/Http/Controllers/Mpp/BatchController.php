<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mpp\StoreBatchRequest;
use App\Models\Mpp\Batch;

class BatchController extends Controller
{
    public function index()
    {
        $batches = Batch::query()->latest('id')->paginate(15);
        return view('mpp.batches.index', compact('batches'));
    }

    public function create()
    {
        return view('mpp.batches.create');
    }

    public function store(StoreBatchRequest $request)
    {
        $batch = Batch::create([
            ...$request->validated(),
            'status' => Batch::HROD_PREPARATION,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('mpp.batches.show', $batch)
            ->with('success', 'Batch created. You can prepare the initial manpower data.');
    }

    public function show(Batch $batch)
    {
        $batch->loadCount(['positions', 'baselinePositions', 'assignments', 'imports']);

        return view('mpp.batches.show', compact('batch'));
    }
}

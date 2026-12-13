<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use App\Models\Mpp\Batch;
use App\Models\Mpp\Position;
use Illuminate\Http\Request;

class ChangeLogController extends Controller
{
    public function index(Request $request, Batch $batch)
    {
        abort_unless($batch->published_at, 404);
        $filters = $request->validate(['action' => ['nullable', 'in:ADD,REPLACE,DELETE,UPDATE_MONTHLY,UPDATE_POSITION']]);
        $query = $batch->changeLogs()->with('actor:id,name');
        if (!empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }
        $logs = $query->latest('id')->paginate(25)->withQueryString();
        $select = 'COUNT(*) as total';
        foreach (Position::MONTHS as $month) {
            $select .= ", SUM(CASE WHEN {$month} = 1 THEN 1 ELSE 0 END) as {$month}";
        }
        $baseline = $batch->baselinePositions()->selectRaw($select)->toBase()->first();
        $working = $batch->positions()->selectRaw($select)->toBase()->first();

        return view('mpp.batches.changes', compact('batch', 'logs', 'filters', 'baseline', 'working'));
    }
}

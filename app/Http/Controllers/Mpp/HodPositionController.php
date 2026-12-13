<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use App\Models\Mpp\Batch;
use App\Models\Mpp\Position;
use App\Services\Mpp\HodPositionService;
use App\Services\Mpp\ScopeSubmissionService;
use App\Services\Mpp\PlanningWorkbook;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class HodPositionController extends Controller
{
    private function identityRules(): array
    {
        return [
            'holder_status' => ['required', 'in:filled,vacant'],
            'employee_name' => ['nullable', 'required_if:holder_status,filled', 'string', 'max:200'],
            'employee_id' => ['nullable', 'string', 'max:20'],
            'join_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
        ];
    }

    private function monthRules(): array
    {
        return array_fill_keys(Position::MONTHS, ['present', 'nullable', 'in:Y,N']);
    }

    private function reasonRules(): array
    {
        return ['reason' => ['nullable', 'string', 'max:2000']];
    }

    public function create(Request $request, Batch $batch, HodPositionService $service)
    {
        $userId = $request->user()->id;
        $service->assertVisible($batch, $userId);
        abort_unless($service->canEdit($batch, $userId), 409);
        $data = $request->validate(['assignment' => ['nullable', 'integer', 'min:1']]);
        $assignments = app(ScopeSubmissionService::class)->openAssignments($batch, $userId);
        $assignment = isset($data['assignment']) ? $service->assignment($batch, $userId, (int) $data['assignment']) : null;
        if ($assignment) $service->ensureSharedScopeOpen($batch, $assignment->scope_type, $assignment->division);
        return view('mpp.hod.create', compact('batch', 'assignments', 'assignment'));
    }

    public function store(Request $request, Batch $batch, HodPositionService $service)
    {
        $userId = $request->user()->id;
        $service->assertVisible($batch, $userId);
        $data = $request->validate(array_merge($this->identityRules(), $this->monthRules(), $this->reasonRules(), [
            'assignment_id' => ['required', 'integer', 'min:1'],
            'job_code' => ['nullable', 'string', 'max:100'],
            'cost_center' => ['nullable', 'string', 'max:150'],
            'pnl_mapping' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:150'],
            'job_grade' => ['nullable', 'string', 'max:100'],
            'reporting_manager' => ['nullable', 'string', 'max:200'],
            'division' => ['nullable', 'string', 'max:150'],
            'store_code' => ['nullable', 'string', 'max:100'],
            'store_status' => ['nullable', 'string', 'max:50'],
            'mall' => ['nullable', 'string', 'max:200'],
            'employee_status' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'remarks' => ['nullable', 'string', 'max:12000'],
        ]));
        $service->add($batch, $userId, $data);
        return redirect()->route('mpp.hod.batches.show', $batch)->with('success', 'New position added.');
    }

    public function edit(Request $request, Batch $batch, int $position, HodPositionService $service)
    {
        $userId = $request->user()->id;
        $service->assertVisible($batch, $userId);
        abort_unless($service->canEdit($batch, $userId), 409);
        $position = $service->position($batch, $userId, $position);
        $service->ensureSharedScopeOpen($batch, $position->position_type, $position->position_type === 'HO' ? $position->division : (string) $position->brand);
        $revision = $service->revision($position);
        return view('mpp.hod.edit', compact('batch', 'position', 'revision'));
    }

    public function replace(Request $request, Batch $batch, int $position, HodPositionService $service)
    {
        $data = $request->validate(array_merge($this->identityRules(), $this->reasonRules(), [
            'revision' => ['required', 'string', 'size:64'],
        ]));
        $changed = $service->change($batch, $request->user()->id, $position, $data, 'REPLACE');
        return redirect()->route('mpp.hod.batches.show', [$batch] + $request->only(['assignment', 'type', 'division', 'page']))->with('success', $changed ? 'Job holder updated.' : 'No changes made.');
    }

    public function monthly(Request $request, Batch $batch, int $position, HodPositionService $service)
    {
        $data = $request->validate(array_merge($this->monthRules(), $this->reasonRules(), [
            'revision' => ['required', 'string', 'size:64'],
        ]));
        $changed = $service->change($batch, $request->user()->id, $position, $data, 'UPDATE_MONTHLY');
        return redirect()->route('mpp.hod.batches.show', [$batch] + $request->only(['assignment', 'type', 'division', 'page']))->with('success', $changed ? 'Monthly planning updated.' : 'No changes made.');
    }

    public function updateCells(Request $request, Batch $batch, int $position, HodPositionService $service)
    {
        $data = $request->validate(['revision' => ['required', 'string', 'size:64'], 'cells' => ['required', 'array', 'size:1']]);
        $service->change($batch, $request->user()->id, $position, $data, 'UPDATE_POSITION');
        return response()->noContent();
    }

    public function download(Request $request, Batch $batch, PlanningWorkbook $workbook)
    {
        $book = $workbook->export($batch, $request->user()->id);
        return response()->streamDownload(function () use ($book) {
            try {
                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, "MPP-{$batch->year}-planning.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function upload(Request $request, Batch $batch, PlanningWorkbook $workbook)
    {
        $request->validate(['workbook' => ['required', 'file', 'mimes:xlsx', 'max:20480']]);
        try {
            $result = $workbook->import($request->file('workbook')->getRealPath(), $batch, $request->user()->id);
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['workbook' => $e->getMessage()]);
        } catch (\PhpOffice\PhpSpreadsheet\Exception | \Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            throw ValidationException::withMessages(['workbook' => 'Unable to apply this workbook. Download a fresh copy and retry.']);
        }
        return redirect()->route('mpp.hod.batches.show', [$batch] + $request->only('type', 'assignment'))->with('success', "{$result['added']} positions added, {$result['updated']} updated.");
    }

    public function destroy(Request $request, Batch $batch, int $position, HodPositionService $service)
    {
        $data = $request->validate([
            'revision' => ['required', 'string', 'size:64'],
            'reason' => ['required', 'string', 'max:2000'],
            'acknowledge' => ['accepted'],
        ]);
        $service->delete($batch, $request->user()->id, $position, $data);
        return redirect()->route('mpp.hod.batches.show', [$batch] + $request->only(['assignment', 'type', 'division', 'page']))->with('success', 'Position removed from planning. History preserved.');
    }
}

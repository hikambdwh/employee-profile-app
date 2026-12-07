<?php

namespace App\Http\Controllers\Mpp;

use App\Http\Controllers\Controller;
use App\Models\Mpp\Batch;
use App\Models\Mpp\MppImport;
use App\Models\Mpp\Position;
use App\Services\Mpp\WorkbookParser;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportController extends Controller
{
    private function assertPreparation(Batch $batch): void
    {
        abort_unless(in_array($batch->status, [Batch::DRAFT, Batch::HROD_PREPARATION], true) && !$batch->published_at, 409, 'Batch is not in preparation.');
        abort_if($batch->positions()->exists() || $batch->baselinePositions()->exists(), 409, 'Existing positions cannot be overwritten.');
    }

    public function store(Request $request, Batch $batch, WorkbookParser $parser)
    {
        $this->assertPreparation($batch);
        $request->validate(['workbook' => ['required', 'file', 'mimes:xlsx', 'max:20480']]);
        $file = $request->file('workbook');
        $path = $file->store('mpp/imports/'.$batch->id, 'local');
        if (!$path) {
            throw ValidationException::withMessages(['workbook' => 'Unable to store workbook.']);
        }
        $upload = MppImport::create([
            'batch_id' => $batch->id,
            'original_filename' => Str::limit($file->getClientOriginalName(), 255, ''),
            'file_path' => $path, 'status' => 'PROCESSING', 'uploaded_by' => $request->user()->id,
        ]);

        try {
            $result = $parser->parse(Storage::disk('local')->path($path), $batch->year);
            $summary = $result;
            // Persist only a bounded preview and aggregate validation data.
            $summary['preview'] = array_slice($summary['positions'], 0, 10);
            unset($summary['positions']);
            $summary['sha256'] = hash_file('sha256', Storage::disk('local')->path($path));
            $upload->update([
                'status' => $result['failed'] ? 'FAILED' : 'VALIDATED',
                'total_rows' => $result['total'], 'success_rows' => count($result['positions']),
                'failed_rows' => $result['failed'], 'error_details' => $summary, 'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            $upload->update(['status' => 'FAILED', 'error_details' => [
                'errors' => [$e instanceof DomainException ? $e->getMessage() : 'Workbook could not be read. Check the template format and try again.'],
            ], 'completed_at' => now()]);
        }
        return redirect()->route('mpp.imports.show', [$batch, $upload]);
    }

    public function show(Batch $batch, MppImport $import)
    {
        abort_unless($import->batch_id === $batch->id, 404);
        return view('mpp.imports.show', ['batch' => $batch, 'upload' => $import, 'summary' => $import->error_details ?? []]);
    }

    public function confirm(Request $request, Batch $batch, MppImport $import, WorkbookParser $parser)
    {
        abort_unless($import->batch_id === $batch->id, 404);
        $this->assertPreparation($batch);
        abort_unless($import->status === 'VALIDATED', 409);
        $request->validate(['acknowledge' => ['accepted']]);
        $path = Storage::disk('local')->path($import->file_path);
        if (!is_file($path) || hash_file('sha256', $path) !== ($import->error_details['sha256'] ?? null)) {
            throw ValidationException::withMessages(['acknowledge' => 'Workbook changed or is missing. Upload it again.']);
        }

        try {
            $result = $parser->parse($path, $batch->year);
        } catch (Throwable $e) {
            throw ValidationException::withMessages(['acknowledge' => 'Workbook could not be revalidated. Upload it again.']);
        }
        if ($result['failed'] || !$result['positions']) {
            throw ValidationException::withMessages(['acknowledge' => 'Workbook validation failed. Upload it again.']);
        }

        DB::transaction(function () use ($batch, $import, $result, $request) {
            $lockedBatch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
            $lockedImport = MppImport::query()->lockForUpdate()->findOrFail($import->id);
            $this->assertPreparation($lockedBatch);
            abort_unless($lockedImport->status === 'VALIDATED' && $lockedImport->batch_id === $lockedBatch->id, 409);
            $now = now();
            foreach (array_chunk($result['positions'], 200) as $chunk) {
                $records = array_map(fn ($row) => array_merge($row, [
                    'batch_id' => $lockedBatch->id, 'import_id' => $lockedImport->id,
                    'position_key' => (string) Str::uuid(), 'created_by' => $request->user()->id,
                    'created_at' => $now, 'updated_at' => $now,
                ]), $chunk);
                Position::query()->insert($records);
            }
            $lockedImport->update(['status' => 'SUCCESS', 'completed_at' => $now]);
            $lockedBatch->update(['status' => Batch::HROD_PREPARATION]);
        });

        return redirect()->route('mpp.positions.index', $batch)->with('success', 'MPP positions imported successfully. Batch remains in preparation.');
    }

    public function positions(Request $request, Batch $batch)
    {
        $filters = $request->validate(['type' => ['nullable', 'in:HO,STORE'], 'division' => ['nullable', 'string', 'max:150']]);
        $query = $batch->positions();
        if (!empty($filters['type'])) $query->where('position_type', $filters['type']);
        if (!empty($filters['division'])) $query->where('division', $filters['division']);
        $positions = $query->orderBy('id')->paginate(50)->withQueryString();
        $divisions = $batch->positions()->distinct()->orderBy('division')->pluck('division');
        return view('mpp.imports.positions', compact('batch', 'positions', 'divisions', 'filters'));
    }
}

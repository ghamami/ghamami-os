<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportMappingRequest;
use App\Http\Requests\Admin\ImportUploadRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Grade;
use App\Models\ImportBatch;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\Import\CustomerImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ImportController extends Controller
{
    public function index(): View
    {
        $syncRuns = SyncRun::with('user:id,name')->latest('started_at')->limit(10)->get();

        return view('admin.imports.index', [
            'syncRuns' => $syncRuns,
            'lastRun' => $syncRuns->first(),
            'batches' => ImportBatch::with('user:id,name')->latest()->limit(10)->get(),
            'apiConfigured' => filled(config('crm.api_key')),
            'grades' => Grade::query()->orderBy('id')->get(['id', 'title']),
            'agents' => User::query()->agents()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function upload(ImportUploadRequest $request, CustomerImportService $service): JsonResponse
    {
        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        $extension = $extension === 'xlsx' ? 'xlsx' : 'csv';

        $path = $file->storeAs('imports', Str::uuid().'.'.$extension, 'local');

        try {
            $rows = $service->readRows(Storage::disk('local')->path($path), $extension);
        } catch (RuntimeException $e) {
            Storage::disk('local')->delete($path);

            return ApiResponse::fail($e->getMessage(), 422);
        } catch (Throwable $e) {
            report($e);
            Storage::disk('local')->delete($path);

            return ApiResponse::fail(__('crm.import.errors.unreadable'), 422);
        }

        if (count($rows) < 2) {
            Storage::disk('local')->delete($path);

            return ApiResponse::fail(__('crm.import.errors.empty'), 422);
        }

        $headers = array_map(fn ($h) => (string) $h, $rows[0]);

        $batch = ImportBatch::create([
            'user_id' => $request->user()->id,
            'filename' => Str::limit($file->getClientOriginalName(), 200, ''),
            'path' => $path,
            'extension' => $extension,
            'status' => ImportBatch::STATUS_UPLOADED,
            'headers' => $headers,
            'total_rows' => count($rows) - 1,
        ]);

        return ApiResponse::ok([
            'batch_id' => $batch->id,
            'filename' => $batch->filename,
            'headers' => $headers,
            'sample' => array_slice($rows, 1, 5),
            'total_rows' => $batch->total_rows,
            'guess' => $service->guessMapping($headers),
            'urls' => [
                'preview' => route('admin.imports.preview', $batch),
                'confirm' => route('admin.imports.confirm', $batch),
            ],
        ], __('crm.import.uploaded'));
    }

    public function preview(ImportMappingRequest $request, ImportBatch $batch, CustomerImportService $service): JsonResponse
    {
        if ($batch->isCompleted() || $batch->status === ImportBatch::STATUS_RUNNING) {
            return ApiResponse::fail(__('crm.import.errors.finished'), 409);
        }

        try {
            $analysis = $service->analyze($batch, $request->mapping());
        } catch (Throwable $e) {
            report($e);

            return ApiResponse::fail(__('crm.import.errors.unreadable'), 422);
        }

        $batch->update(['status' => ImportBatch::STATUS_PREVIEWED, 'mapping' => $request->mapping()]);

        return ApiResponse::ok([
            'counts' => $analysis['counts'],
            'samples' => $service->samples($analysis['items']),
        ]);
    }

    public function confirm(ImportMappingRequest $request, ImportBatch $batch, CustomerImportService $service): JsonResponse
    {
        set_time_limit(300);

        $claimed = ImportBatch::query()
            ->whereKey($batch->id)
            ->whereIn('status', [ImportBatch::STATUS_UPLOADED, ImportBatch::STATUS_PREVIEWED])
            ->update(['status' => ImportBatch::STATUS_RUNNING]);

        if ($claimed === 0) {
            return ApiResponse::fail(__('crm.import.errors.finished'), 409);
        }

        $batch->refresh();

        try {
            $result = $service->commit($batch, $request->mapping());
        } catch (Throwable $e) {
            report($e);
            $batch->update(['status' => ImportBatch::STATUS_PREVIEWED]);

            return ApiResponse::fail(__('crm.import.errors.failed'), 500);
        }

        return ApiResponse::ok(
            $result + ['report_url' => $result['has_report'] ? route('admin.imports.report', $batch) : null],
            __('crm.import.completed', ['count' => fa($result['created'])])
        );
    }

    public function report(ImportBatch $batch): StreamedResponse
    {
        abort_unless($batch->report_path && Storage::disk('local')->exists($batch->report_path), 404);

        return Storage::disk('local')->download($batch->report_path, "import-{$batch->id}-report.csv");
    }
}

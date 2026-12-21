<?php

namespace App\Http\Controllers\Api;

use App\Jobs\ProcessExportJob;
use App\Models\ExportJob;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ExportController extends Controller
{
    public function store(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('create', [ExportJob::class, $this->workspace($project->workspace_id)]);

        $data = $request->validate([
            'format' => ['required', 'in:md,pdf,docx,json'],
            'artifact_refs' => ['required', 'array'],
            'options' => ['sometimes', 'array'],
            'locale' => ['sometimes', 'string', 'max:8'],
        ]);

        $key = $request->header('Idempotency-Key');
        if (! is_string($key) || trim($key) === '' || strlen($key) > 120) {
            throw ValidationException::withMessages(['Idempotency-Key' => ['A valid idempotency key is required.']]);
        }

        $job = ExportJob::query()->firstOrCreate(
            ['workspace_id' => $project->workspace_id, 'idempotency_key' => $key],
            [
                'workspace_id' => $project->workspace_id,
                'project_id' => $project->id,
                'requested_by' => $request->user()->id,
                'format' => $data['format'],
                'status' => 'queued',
                'idempotency_key' => $key,
                'artifact_refs' => $data['artifact_refs'],
                'options_json' => array_merge($data['options'] ?? [], [
                    'locale' => $data['locale'] ?? 'bn',
                ]),
            ]
        );

        if ($job->wasRecentlyCreated) {
            ProcessExportJob::dispatch($job->id)->onQueue('exports');
            app(AuditLogger::class)->record($request, 'export.queued', 'export_job', $job->id, $job->workspace_id, [
                'format' => $data['format'],
            ]);
        }

        return $this->success($this->resource($job->refresh()), $job->wasRecentlyCreated ? 202 : 200);
    }

    public function show(Request $request, string $exportId): JsonResponse
    {
        $job = $this->exportJob($exportId);
        Gate::authorize('view', $job);

        return $this->success($this->resource($job));
    }

    public function download(Request $request, string $exportJob): JsonResponse|StreamedResponse|BinaryFileResponse
    {
        $job = $this->exportJob($exportJob);
        Gate::authorize('view', $job);

        if ($job->status !== 'completed' || $job->file_path === null) {
            throw new ConflictHttpException('Export is not ready.');
        }

        if ($job->expires_at !== null && $job->expires_at->isPast()) {
            throw new NotFoundHttpException('Export download expired.');
        }

        $disk = Storage::disk($job->file_disk ?: 'local');
        if (! $disk->exists($job->file_path)) {
            throw new NotFoundHttpException('Export file not found.');
        }

        return $disk->download($job->file_path, $job->file_name ?: 'export');
    }

    protected function exportJob(string $exportId): ExportJob
    {
        return ExportJob::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->whereKey($exportId)
            ->firstOrFail();
    }

    private function resource(ExportJob $job): array
    {
        $data = $job->only([
            'id',
            'workspace_id',
            'project_id',
            'format',
            'status',
            'artifact_refs',
            'options_json',
            'file_name',
            'file_size_bytes',
            'error_code',
            'error_detail',
            'expires_at',
            'started_at',
            'finished_at',
            'created_at',
            'updated_at',
        ]);

        $data['download_url'] = $job->status === 'completed'
            ? URL::temporarySignedRoute('exports.download', now()->addMinutes(10), ['exportJob' => $job->id])
            : null;

        return $data;
    }
}

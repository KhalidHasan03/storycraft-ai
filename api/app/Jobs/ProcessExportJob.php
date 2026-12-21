<?php

namespace App\Jobs;

use App\Models\ExportJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessExportJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public string $exportJobId) {}

    public function uniqueId(): string
    {
        return $this->exportJobId;
    }

    public function handle(): void
    {
        $job = ExportJob::query()->find($this->exportJobId);

        if ($job === null || in_array($job->status, ['completed', 'failed', 'cancelled'], true)) {
            return;
        }

        DB::transaction(function () use ($job) {
            $locked = ExportJob::query()->whereKey($job->id)->lockForUpdate()->first();

            if ($locked === null || in_array($locked->status, ['completed', 'failed', 'cancelled'], true)) {
                return;
            }

            $locked->update([
                'status' => 'running',
                'started_at' => $locked->started_at ?? now(),
            ]);

            try {
                $fileName = 'storycraft-'.$locked->id.'.json';
                $path = 'exports/'.$fileName;
                $payload = json_encode([
                    'export_job_id' => $locked->id,
                    'project_id' => $locked->project_id,
                    'format' => $locked->format,
                    'artifact_refs' => $locked->artifact_refs,
                    'options' => $locked->options_json,
                    'render_mode' => 'stub',
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

                Storage::disk('local')->put($path, $payload);

                $locked->update([
                    'status' => 'completed',
                    'file_disk' => 'local',
                    'file_path' => $path,
                    'file_name' => $fileName,
                    'file_size_bytes' => strlen((string) $payload),
                    'expires_at' => now()->addDay(),
                    'finished_at' => now(),
                ]);
            } catch (Throwable $exception) {
                $locked->update([
                    'status' => 'failed',
                    'error_code' => 'internal_error',
                    'error_detail' => 'Export render failed',
                    'finished_at' => now(),
                ]);
            }
        });
    }
}

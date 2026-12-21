<?php

namespace Tests\Feature;

use App\Jobs\ProcessExportJob;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExportTest extends TestCase
{
    public function test_export_is_idempotent_and_download_is_authorized(): void
    {
        Storage::fake('local');
        Queue::fake();
        $registered = $this->registerUser();
        $project = $this->createProject($registered['workspace']);
        $payload = [
            'format' => 'json',
            'artifact_refs' => [['type' => 'brief', 'id' => '00000000-0000-0000-0000-000000000001']],
            'locale' => 'bn',
        ];

        $first = $this->postJson('/api/v1/projects/'.$project->id.'/exports', $payload, [
            'Idempotency-Key' => 'export-001',
        ])->assertAccepted()->json('data');

        $this->postJson('/api/v1/projects/'.$project->id.'/exports', $payload, [
            'Idempotency-Key' => 'export-001',
        ])->assertOk()->assertJsonPath('data.id', $first['id']);

        Queue::assertPushed(ProcessExportJob::class, 1);
        (new ProcessExportJob($first['id']))->handle();

        $show = $this->getJson('/api/v1/exports/'.$first['id'])
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.format', 'json');

        $downloadUrl = $show->json('data.download_url');
        $this->assertIsString($downloadUrl);

        $this->get($downloadUrl)->assertOk();
    }

    public function test_export_requires_idempotency_key(): void
    {
        $registered = $this->registerUser();
        $project = $this->createProject($registered['workspace']);

        $this->postJson('/api/v1/projects/'.$project->id.'/exports', [
            'format' => 'md',
            'artifact_refs' => [],
        ])->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed');
    }
}

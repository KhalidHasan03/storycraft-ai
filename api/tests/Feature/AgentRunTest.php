<?php

namespace Tests\Feature;

use App\Jobs\ProcessAgentRun;
use App\Models\AgentRun;
use App\Models\CreativeBrief;
use App\Models\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AgentRunTest extends TestCase
{
    public function test_generation_is_queued_and_idempotent(): void
    {
        Queue::fake();
        $registered = $this->registerUser();
        $project = $this->createProject($registered['workspace']);

        $response = $this->postJson('/api/v1/projects/'.$project->id.'/generate/brief', [
            'input' => ['idea_text' => 'অফিসে দেরি নিয়ে মজার গল্প'],
            'options' => ['locale' => 'bn'],
        ], ['Idempotency-Key' => 'brief-001']);

        $response->assertAccepted()
            ->assertJsonPath('data.job.status', 'queued')
            ->assertJsonPath('data.run.status', 'queued');

        $runId = $response->json('data.run.id');
        $this->assertSame(1, AgentRun::query()->count());
        Queue::assertPushed(ProcessAgentRun::class, 1);

        $this->postJson('/api/v1/projects/'.$project->id.'/generate/brief', [
            'input' => ['idea_text' => 'different input'],
        ], ['Idempotency-Key' => 'brief-001'])
            ->assertOk()
            ->assertJsonPath('data.run.id', $runId);

        $this->assertSame(1, AgentRun::query()->count());
        Queue::assertPushed(ProcessAgentRun::class, 1);
    }

    public function test_generation_requires_idempotency_key_and_rejects_unknown_stage(): void
    {
        $registered = $this->registerUser();
        $project = $this->createProject($registered['workspace']);

        $this->postJson('/api/v1/projects/'.$project->id.'/generate/brief', [
            'input' => ['idea_text' => 'test'],
        ])->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed');

        $this->postJson('/api/v1/projects/'.$project->id.'/generate/unknown', [
            'input' => ['idea_text' => 'test'],
        ], ['Idempotency-Key' => 'unknown-stage'])
            ->assertUnprocessable();
    }

    public function test_cancel_retry_and_polling_fallback(): void
    {
        Queue::fake();
        $registered = $this->registerUser();
        $project = $this->createProject($registered['workspace']);

        $runId = $this->postJson('/api/v1/projects/'.$project->id.'/generate/script', [
            'input' => ['idea_text' => 'script'],
        ], ['Idempotency-Key' => 'script-001'])->assertAccepted()->json('data.run.id');

        $this->getJson('/api/v1/jobs/'.$runId)
            ->assertOk()
            ->assertJsonPath('data.id', $runId)
            ->assertJsonPath('data.progress', 0);

        $this->postJson('/api/v1/jobs/'.$runId.'/cancel')->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->postJson('/api/v1/jobs/'.$runId.'/retry', [], ['Idempotency-Key' => 'script-001'])
            ->assertConflict();

        $retry = $this->postJson('/api/v1/jobs/'.$runId.'/retry', [], ['Idempotency-Key' => 'script-002'])
            ->assertAccepted()
            ->assertJsonPath('data.run.status', 'queued');

        $this->assertNotSame($runId, $retry->json('data.run.id'));

        $this->getJson('/api/v1/jobs/'.$retry->json('data.run.id').'/events')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/event-stream; charset=utf-8');
    }

    public function test_worker_generates_and_persists_assistant_response_and_brief(): void
    {
        $registered = $this->registerUser();
        $project = $this->createProject($registered['workspace']);
        $this->postJson('/api/v1/workspaces/'.$registered['workspace']->id.'/providers', [
            'provider' => 'openai', 'display_name' => 'Test provider', 'config' => ['model' => 'test-model'],
            'secret' => 'test-secret', 'is_enabled' => true, 'is_default' => true,
        ])->assertCreated()->json('data');
        $conversation = $this->postJson('/api/v1/projects/'.$project->id.'/conversations', ['title' => 'Test idea'])
            ->assertCreated()->json('data');
        $this->postJson('/api/v1/conversations/'.$conversation['id'].'/messages', ['content_md' => 'A mystery on a night train'])
            ->assertCreated();

        Http::fake(['https://api.openai.com/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => json_encode([
                'title' => 'The Last Night Train', 'logline' => 'A conductor finds a clue.',
                'synopsis' => 'A suspenseful train mystery.', 'genre' => 'Mystery',
                'themes' => ['trust'], 'characters' => ['Mara'], 'plot_beats' => ['A clue appears'],
            ])]]],
        ])]);

        $runId = $this->postJson('/api/v1/projects/'.$project->id.'/generate/brief', [
            'conversation_id' => $conversation['id'], 'input' => ['idea' => 'A mystery on a night train'],
        ], ['Idempotency-Key' => 'worker-001'])->json('data.run.id');

        $job = new ProcessAgentRun($runId);
        $job->handle();
        $job->handle();

        $this->getJson('/api/v1/jobs/'.$runId)
            ->assertOk()
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.progress', 100)
            ->assertJsonPath('data.artifact_ref.type', 'brief');
        $this->assertSame(1, CreativeBrief::query()->where('project_id', $project->id)->count());
        $this->assertDatabaseHas('messages', ['conversation_id' => $conversation['id'], 'role' => 'assistant']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-secret'));
    }

    public function test_worker_reports_missing_provider_instead_of_false_success(): void
    {
        $registered = $this->registerUser();
        $project = $this->createProject($registered['workspace']);
        $runId = $this->postJson('/api/v1/projects/'.$project->id.'/generate/brief', [
            'input' => ['idea' => 'A mystery on a night train'],
        ], ['Idempotency-Key' => 'worker-no-provider'])->json('data.run.id');

        (new ProcessAgentRun($runId))->handle();

        $this->getJson('/api/v1/jobs/'.$runId)->assertOk()
            ->assertJsonPath('data.status', 'failed_recoverable')
            ->assertJsonPath('data.error.code', 'generation_failed')
            ->assertJsonPath('data.error.message', 'No enabled AI provider is configured for this workspace. Add and enable a provider in workspace settings.');
    }
}

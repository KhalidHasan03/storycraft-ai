<?php

namespace App\Http\Controllers\Api;

use App\Jobs\ProcessAgentRun;
use App\Models\AgentRun;
use App\Models\Conversation;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AgentRunController extends Controller
{
    private const STAGES = [
        'brief' => 'Idea Analyzer',
        'story' => 'Story Writer',
        'script' => 'Script Writer',
        'characters' => 'Character Designer',
        'storyboard' => 'Storyboard Agent',
        'prompts' => 'Prompt Engineer',
        'content_package' => 'Content Strategist',
        'review' => 'Quality Reviewer',
    ];

    public function generate(Request $request, string $projectId, string $stage): JsonResponse
    {
        if (! array_key_exists($stage, self::STAGES)) {
            throw ValidationException::withMessages(['stage' => ['Unsupported generation stage.']]);
        }

        $project = $this->project($projectId);
        Gate::authorize('create', [AgentRun::class, $this->workspace($project->workspace_id)]);

        $data = $request->validate([
            'conversation_id' => ['sometimes', 'nullable', 'uuid'],
            'input' => ['required', 'array'],
            'source_artifact_ids' => ['sometimes', 'array'],
            'options' => ['sometimes', 'array'],
        ]);

        if (isset($data['conversation_id'])) {
            Conversation::query()
                ->where('workspace_id', $project->workspace_id)
                ->where('project_id', $project->id)
                ->whereKey($data['conversation_id'])
                ->firstOrFail();
        }

        $key = $this->idempotencyKey($request);
        $attributes = [
            'workspace_id' => $project->workspace_id,
            'project_id' => $project->id,
            'conversation_id' => $data['conversation_id'] ?? null,
            'stage' => $stage,
            'agent_name' => self::STAGES[$stage],
            'status' => 'queued',
            'idempotency_key' => $key,
            'input_json' => [
                'input' => $data['input'],
                'source_artifact_ids' => $data['source_artifact_ids'] ?? [],
                'options' => $data['options'] ?? [],
            ],
            'model_profile_json' => [
                'provider' => 'unconfigured',
                'license_status' => 'unverified',
            ],
        ];

        $run = AgentRun::query()->firstOrCreate(
            ['workspace_id' => $project->workspace_id, 'idempotency_key' => $key],
            $attributes
        );

        if ($run->wasRecentlyCreated) {
            ProcessAgentRun::dispatch($run->id)->onQueue('agents');
            app(AuditLogger::class)->record($request, 'agent_run.queued', 'agent_run', $run->id, $run->workspace_id, [
                'stage' => $stage,
            ]);
        }

        return $this->success([
            'job' => $this->jobResource($run->refresh()),
            'run' => [
                'id' => $run->id,
                'status' => $run->status,
            ],
        ], $run->wasRecentlyCreated ? 202 : 200);
    }

    public function index(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('view', $project);

        $runs = AgentRun::query()
            ->where('workspace_id', $project->workspace_id)
            ->where('project_id', $project->id)
            ->cursorPaginate($this->limit($request));

        return $this->paginated($runs);
    }

    public function show(Request $request, string $jobId): JsonResponse
    {
        $run = $this->run($jobId);
        Gate::authorize('view', $run);

        return $this->success($this->jobResource($run));
    }

    public function cancel(Request $request, string $jobId): JsonResponse
    {
        $run = $this->run($jobId);
        Gate::authorize('update', $run);

        if (in_array($run->status, ['completed', 'failed', 'cancelled'], true)) {
            throw new ConflictHttpException('Job cannot be cancelled in its current state.');
        }

        $run->update(['status' => 'cancelled', 'finished_at' => now()]);
        app(AuditLogger::class)->record($request, 'agent_run.cancelled', 'agent_run', $run->id, $run->workspace_id);

        return $this->success($this->jobResource($run->refresh()));
    }

    public function retry(Request $request, string $jobId): JsonResponse
    {
        $previous = $this->run($jobId);
        Gate::authorize('create', [AgentRun::class, $this->workspace($previous->workspace_id)]);

        if (! in_array($previous->status, ['failed', 'failed_recoverable', 'cancelled'], true)) {
            throw new ConflictHttpException('Only failed or cancelled jobs can be retried.');
        }

        $key = $this->idempotencyKey($request);
        if ($key === $previous->idempotency_key) {
            throw new ConflictHttpException('Retry requires a new idempotency key.');
        }

        $run = DB::transaction(function () use ($previous, $key) {
            return AgentRun::query()->firstOrCreate(
                ['workspace_id' => $previous->workspace_id, 'idempotency_key' => $key],
                [
                    'workspace_id' => $previous->workspace_id,
                    'project_id' => $previous->project_id,
                    'conversation_id' => $previous->conversation_id,
                    'stage' => $previous->stage,
                    'agent_name' => $previous->agent_name,
                    'status' => 'queued',
                    'idempotency_key' => $key,
                    'input_json' => $previous->input_json,
                    'model_profile_json' => $previous->model_profile_json,
                    'attempt' => $previous->attempt + 1,
                ]
            );
        });

        if ($run->wasRecentlyCreated) {
            ProcessAgentRun::dispatch($run->id)->onQueue('agents');
            app(AuditLogger::class)->record($request, 'agent_run.retried', 'agent_run', $run->id, $run->workspace_id);
        }

        return $this->success([
            'job' => $this->jobResource($run->refresh()),
            'run' => ['id' => $run->id, 'status' => $run->status],
        ], $run->wasRecentlyCreated ? 202 : 200);
    }

    public function events(Request $request, string $jobId): StreamedResponse
    {
        $run = $this->run($jobId);
        Gate::authorize('view', $run);

        return response()->stream(function () use ($run) {
            $runId = $run->id;
            $emitted = [];

            for ($i = 0; $i < 3; $i++) {
                $fresh = AgentRun::query()->find($runId);
                if ($fresh === null) {
                    return;
                }

                $event = match ($fresh->status) {
                    'queued' => 'job.queued',
                    'running', 'validating', 'needs_repair', 'awaiting_approval' => 'job.running',
                    'completed' => 'job.completed',
                    'failed', 'failed_recoverable' => 'job.failed',
                    'cancelled' => 'job.failed',
                    default => 'job.running',
                };

                if (! in_array($event.$fresh->status, $emitted, true)) {
                    $emitted[] = $event.$fresh->status;
                    echo 'event: '.$event."\n";
                    echo 'data: '.json_encode($this->jobResource($fresh), JSON_UNESCAPED_UNICODE)."\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                }

                if (in_array($fresh->status, ['completed', 'failed', 'failed_recoverable', 'cancelled'], true)) {
                    return;
                }

                sleep(1);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    protected function run(string $jobId): AgentRun
    {
        return AgentRun::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->whereKey($jobId)
            ->firstOrFail();
    }

    protected function jobResource(AgentRun $run): array
    {
        return [
            'id' => $run->id,
            'status' => $run->status,
            'stage' => $run->stage,
            'project_id' => $run->project_id,
            'progress' => $this->progress($run->status),
            'artifact_ref' => $run->output_artifact_id === null ? null : [
                'type' => $run->output_artifact_type,
                'id' => $run->output_artifact_id,
            ],
            'error' => $run->error_code === null ? null : [
                'code' => $run->error_code,
                'message' => $run->error_detail,
            ],
            'updated_at' => $run->updated_at?->toISOString(),
        ];
    }

    private function progress(string $status): int
    {
        return match ($status) {
            'queued' => 0,
            'running', 'validating', 'needs_repair', 'awaiting_approval' => 50,
            'completed' => 100,
            default => 0,
        };
    }

    private function idempotencyKey(Request $request): string
    {
        $key = $request->header('Idempotency-Key');
        if (! is_string($key) || trim($key) === '' || strlen($key) > 120) {
            throw ValidationException::withMessages(['Idempotency-Key' => ['A valid idempotency key is required.']]);
        }

        return $key;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Jobs\ProcessAgentRun;
use App\Models\AgentRun;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('create', [AgentRun::class, $this->workspace($project->workspace_id)]);

        $data = $request->validate([
            'artifact_type' => ['required', 'string', 'max:40'],
            'artifact_id' => ['required', 'uuid'],
            'rubric_profile' => ['sometimes', 'nullable', 'string', 'max:80'],
        ]);

        $key = $request->header('Idempotency-Key');
        if (! is_string($key) || trim($key) === '' || strlen($key) > 120) {
            throw ValidationException::withMessages(['Idempotency-Key' => ['A valid idempotency key is required.']]);
        }

        $run = AgentRun::query()->firstOrCreate(
            ['workspace_id' => $project->workspace_id, 'idempotency_key' => $key],
            [
                'workspace_id' => $project->workspace_id,
                'project_id' => $project->id,
                'stage' => 'review',
                'agent_name' => 'Quality Reviewer',
                'status' => 'queued',
                'idempotency_key' => $key,
                'input_json' => $data,
                'model_profile_json' => [
                    'provider' => 'unconfigured',
                    'license_status' => 'unverified',
                ],
            ]
        );

        if ($run->wasRecentlyCreated) {
            ProcessAgentRun::dispatch($run->id)->onQueue('agents');
            app(AuditLogger::class)->record($request, 'review.queued', 'review', $run->id, $run->workspace_id);
        }

        return $this->success([
            'id' => $run->id,
            'project_id' => $run->project_id,
            'status' => $run->status,
            'artifact_type' => $data['artifact_type'],
            'artifact_id' => $data['artifact_id'],
        ], $run->wasRecentlyCreated ? 202 : 200);
    }

    public function index(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('view', $project);

        $reviews = AgentRun::query()
            ->where('workspace_id', $project->workspace_id)
            ->where('project_id', $project->id)
            ->where('stage', 'review')
            ->cursorPaginate($this->limit($request));

        return $this->paginated($reviews);
    }

    public function show(Request $request, string $reviewId): JsonResponse
    {
        $run = AgentRun::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->where('stage', 'review')
            ->whereKey($reviewId)
            ->firstOrFail();
        Gate::authorize('view', $run);

        $output = $run->output_json ?? [];

        return $this->success([
            'id' => $run->id,
            'project_id' => $run->project_id,
            'status' => $run->status,
            'artifact_type' => $run->input_json['artifact_type'] ?? null,
            'artifact_id' => $run->input_json['artifact_id'] ?? null,
            'report' => [
                'issues' => $output['issues'] ?? [],
                'scores' => $output['scores'] ?? [],
                'render_mode' => $output['status'] ?? 'pending',
            ],
        ]);
    }
}

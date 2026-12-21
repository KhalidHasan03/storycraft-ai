<?php

namespace App\Http\Controllers\Api;

use App\Models\Project;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    public function index(Request $request, string $workspaceId): JsonResponse
    {
        $workspace = $this->workspace($workspaceId);
        Gate::authorize('viewAny', [Project::class, $workspace]);

        $query = Project::query()->where('workspace_id', $workspace->id);

        if ($request->filled('status')) {
            $status = $request->validate(['status' => ['in:active,archived']])['status'];
            $query->where('status', $status);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }
        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where('title', 'like', $term);
        }

        return $this->paginated($query->orderByDesc('updated_at')->orderByDesc('id')->cursorPaginate($this->limit($request)));
    }

    public function store(Request $request, string $workspaceId): JsonResponse
    {
        $workspace = $this->workspace($workspaceId);
        Gate::authorize('manageProjects', $workspace);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'string', 'max:40'],
            'language_mode' => ['sometimes', 'in:bn,en,mixed'],
            'status' => ['sometimes', 'in:active,archived'],
        ]);

        $project = Project::create([
            'workspace_id' => $workspace->id,
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($workspace->id, $data['title']),
            'type' => $data['type'],
            'language_mode' => $data['language_mode'] ?? 'bn',
            'status' => $data['status'] ?? 'active',
            'created_by' => $request->user()->id,
        ]);

        app(AuditLogger::class)->record($request, 'project.created', 'project', $project->id, $workspace->id);

        return $this->created($this->resource($project));
    }

    public function show(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('view', $project);

        return $this->success($this->resource($project));
    }

    public function update(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('update', $project);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'type' => ['sometimes', 'string', 'max:40'],
            'language_mode' => ['sometimes', 'in:bn,en,mixed'],
            'status' => ['sometimes', 'in:active,archived'],
            'current_brief_version_id' => ['sometimes', 'nullable', 'uuid'],
        ]);

        $project->update($data);

        app(AuditLogger::class)->record($request, 'project.updated', 'project', $project->id, $project->workspace_id);

        return $this->success($this->resource($project->refresh()));
    }

    public function destroy(Request $request, string $projectId): JsonResponse
    {
        $project = $this->project($projectId);
        Gate::authorize('delete', $project);
        $project->delete();

        app(AuditLogger::class)->record($request, 'project.archived', 'project', $project->id, $project->workspace_id);

        return $this->noContent();
    }

    private function resource(Project $project): array
    {
        return [
            'id' => $project->id,
            'workspace_id' => $project->workspace_id,
            'title' => $project->title,
            'slug' => $project->slug,
            'type' => $project->type,
            'language_mode' => $project->language_mode,
            'status' => $project->status,
            'current_brief_version_id' => $project->current_brief_version_id,
            'created_at' => $project->created_at?->toISOString(),
            'updated_at' => $project->updated_at?->toISOString(),
        ];
    }

    private function uniqueSlug(string $workspaceId, string $title): string
    {
        $base = Str::limit($this->slug($title), 124, '');
        $slug = $base;
        $suffix = 2;

        while (Project::query()->where('workspace_id', $workspaceId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return Str::limit($slug, 140, '');
    }
}

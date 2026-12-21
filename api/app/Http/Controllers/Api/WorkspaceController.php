<?php

namespace App\Http\Controllers\Api;

use App\Models\Workspace;
use App\Models\WorkspaceUser;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class WorkspaceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Workspace::class);

        $workspaces = $request->user()->workspaces()
            ->withPivot('role')
            ->cursorPaginate($this->limit($request));

        return $this->paginated($workspaces);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Workspace::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['sometimes', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', 'unique:workspaces,slug'],
            'settings' => ['sometimes', 'array'],
        ]);

        $workspace = Workspace::create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? $this->uniqueSlug($data['name']),
            'owner_id' => $request->user()->id,
            'settings_json' => $data['settings'] ?? [],
        ]);

        WorkspaceUser::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        app(AuditLogger::class)->record($request, 'workspace.created', 'workspace', $workspace->id, $workspace->id);

        return $this->created($this->workspaceResource($workspace, $request->user()));
    }

    public function show(Request $request, string $workspaceId): JsonResponse
    {
        $workspace = $this->workspace($workspaceId);
        Gate::authorize('view', $workspace);

        return $this->success($this->workspaceResource($workspace, $request->user()));
    }

    public function update(Request $request, string $workspaceId): JsonResponse
    {
        $workspace = $this->workspace($workspaceId);
        Gate::authorize('update', $workspace);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'settings' => ['sometimes', 'array'],
        ]);

        $changes = [];
        if (array_key_exists('name', $data)) {
            $changes['name'] = $data['name'];
        }
        if (array_key_exists('settings', $data)) {
            $changes['settings_json'] = $data['settings'];
        }
        $workspace->update($changes);

        app(AuditLogger::class)->record($request, 'workspace.updated', 'workspace', $workspace->id, $workspace->id);

        return $this->success($this->workspaceResource($workspace->refresh(), $request->user()));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit($this->slug($name), 74, '');
        $slug = $base;
        $suffix = 2;

        while (Workspace::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return Str::limit($slug, 80, '');
    }
}

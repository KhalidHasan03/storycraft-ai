<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller as BaseController;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Support\ApiResponse;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Controller extends BaseController
{
    use ApiResponse;

    protected function scope(): WorkspaceContext
    {
        return app(WorkspaceContext::class);
    }

    protected function workspace(string $workspaceId): Workspace
    {
        return $this->scope()->workspaceFor($this->authenticatedUser(), $workspaceId);
    }

    protected function project(string $projectId): Project
    {
        return Project::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->whereKey($projectId)
            ->firstOrFail();
    }

    protected function modelInWorkspace(string $modelClass, string $id): Model
    {
        return $modelClass::query()
            ->whereIn('workspace_id', $this->workspaceIds())
            ->whereKey($id)
            ->firstOrFail();
    }

    protected function authenticatedUser(): User
    {
        $user = request()->user();
        abort_unless($user !== null, 401);

        return $user;
    }

    protected function workspaceIds(): array
    {
        $user = $this->authenticatedUser();

        return $user->workspaces()->pluck('workspaces.id')
            ->merge($user->ownedWorkspaces()->pluck('id'))
            ->unique()
            ->values()
            ->all();
    }

    protected function slug(string $value): string
    {
        $slug = Str::slug($value);

        return $slug === '' ? 'item-'.Str::lower(Str::random(8)) : $slug;
    }

    protected function limit(Request $request): int
    {
        return min(100, max(1, (int) $request->integer('limit', 20)));
    }

    protected function userResource(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'locale' => $user->locale,
            'avatar_url' => $user->avatar_url,
            'is_active' => $user->is_active,
            'created_at' => $user->created_at?->toISOString(),
        ];
    }

    protected function workspaceResource(Workspace $workspace, User $user): array
    {
        return [
            'id' => $workspace->id,
            'name' => $workspace->name,
            'slug' => $workspace->slug,
            'settings' => $workspace->settings_json ?? [],
            'role' => $this->scope()->roleFor($user, $workspace),
            'created_at' => $workspace->created_at?->toISOString(),
        ];
    }
}

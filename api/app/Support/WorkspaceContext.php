<?php

namespace App\Support;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

class WorkspaceContext
{
    public function workspaceFor(User $user, string $workspaceId): Workspace
    {
        $workspace = Workspace::query()->findOrFail($workspaceId);
        $membership = $user->workspaces()->whereKey($workspaceId)->first();

        if ($membership === null) {
            throw new AuthorizationException('Workspace access denied.');
        }

        if ($workspace->owner_id === $user->id) {
            return $workspace;
        }

        return $workspace;
    }

    public function roleFor(User $user, Workspace $workspace): string
    {
        if ($workspace->owner_id === $user->id) {
            return 'owner';
        }

        $role = $workspace->users()->whereKey($user->id)->first()?->pivot->role;

        return is_string($role) ? $role : 'none';
    }

    public function modelWorkspace(Model $model): ?Workspace
    {
        if ($model instanceof Workspace) {
            return $model;
        }

        if (isset($model->workspace_id)) {
            return Workspace::query()->find($model->workspace_id);
        }

        return null;
    }

    public function assertMember(User $user, Workspace $workspace): void
    {
        if ($this->roleFor($user, $workspace) === 'none') {
            throw new AuthorizationException('Workspace access denied.');
        }
    }

    public function assertCanWrite(User $user, Workspace $workspace): void
    {
        $role = $this->roleFor($user, $workspace);
        if (! in_array($role, ['owner', 'admin', 'editor'], true)) {
            throw new AuthorizationException('Write access denied.');
        }
    }

    public function assertCanApprove(User $user, Workspace $workspace): void
    {
        $role = $this->roleFor($user, $workspace);
        if (! in_array($role, ['owner', 'admin'], true)) {
            throw new AuthorizationException('Approval access denied.');
        }
    }
}

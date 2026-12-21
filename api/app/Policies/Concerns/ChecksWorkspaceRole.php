<?php

namespace App\Policies\Concerns;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Model;

trait ChecksWorkspaceRole
{
    protected function resolvedWorkspace(Model $subject): ?Workspace
    {
        if ($subject instanceof Workspace) {
            return $subject;
        }

        if (isset($subject->workspace_id)) {
            return Workspace::query()->find($subject->workspace_id);
        }

        return null;
    }

    protected function role(User $user, Workspace $workspace): string
    {
        if ($workspace->owner_id === $user->id) {
            return 'owner';
        }

        $role = $workspace->users()->whereKey($user->id)->first()?->pivot->role;

        return is_string($role) ? $role : 'none';
    }

    protected function isMember(User $user, Workspace $workspace): bool
    {
        return $this->role($user, $workspace) !== 'none';
    }

    protected function isWriter(User $user, Workspace $workspace): bool
    {
        return in_array($this->role($user, $workspace), ['owner', 'admin', 'editor'], true);
    }

    protected function isApprover(User $user, Workspace $workspace): bool
    {
        return in_array($this->role($user, $workspace), ['owner', 'admin'], true);
    }
}

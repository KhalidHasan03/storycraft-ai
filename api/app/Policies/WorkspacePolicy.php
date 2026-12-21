<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspaceRole;

class WorkspacePolicy
{
    use ChecksWorkspaceRole;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Workspace $workspace): bool
    {
        return $this->isMember($user, $workspace);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Workspace $workspace): bool
    {
        return $this->isWriter($user, $workspace);
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        return in_array($this->role($user, $workspace), ['owner', 'admin'], true);
    }

    public function manageProjects(User $user, Workspace $workspace): bool
    {
        return $this->isWriter($user, $workspace);
    }

    public function manageSettings(User $user, Workspace $workspace): bool
    {
        return in_array($this->role($user, $workspace), ['owner', 'admin'], true);
    }
}

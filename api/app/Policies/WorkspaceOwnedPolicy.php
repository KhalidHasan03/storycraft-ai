<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspaceRole;
use Illuminate\Database\Eloquent\Model;

class WorkspaceOwnedPolicy
{
    use ChecksWorkspaceRole;

    public function viewAny(User $user, Workspace $workspace): bool
    {
        return $this->isMember($user, $workspace);
    }

    public function view(User $user, Model $model): bool
    {
        $workspace = $this->resolvedWorkspace($model);

        return $workspace !== null && $this->isMember($user, $workspace);
    }

    public function create(User $user, Workspace $workspace): bool
    {
        return $this->isWriter($user, $workspace);
    }

    public function update(User $user, Model $model): bool
    {
        $workspace = $this->resolvedWorkspace($model);

        return $workspace !== null && $this->isWriter($user, $workspace);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }

    public function approve(User $user, Model $model): bool
    {
        $workspace = $this->resolvedWorkspace($model);

        return $workspace !== null && $this->isApprover($user, $workspace);
    }
}

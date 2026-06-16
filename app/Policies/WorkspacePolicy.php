<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Workspace $workspace): bool
    {
        // Check if user is the team owner
        if ($user->id === $workspace->team->owner_id) {
            return true;
        }

        // Check if user belongs to the team of the workspace
        if ($workspace->team->users()->where('user_id', $user->id)->exists()) {
            return true;
        }

        // Check if user has any shared collections in this workspace
        return $user->permittedCollections()->where('workspace_id', $workspace->id)->exists();
    }

    public function create(User $user): bool
    {
        return true; // Any user can create a workspace in their teams (simplified)
    }

    public function update(User $user, Workspace $workspace): bool
    {
        // Check if user is the team owner
        if ($user->id === $workspace->team->owner_id) {
            return true;
        }

        return $workspace->team->users()
            ->where('user_id', $user->id)
            ->wherePivotIn('role', ['owner', 'admin', 'editor'])
            ->exists();
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        // Check if user is the team owner
        if ($user->id === $workspace->team->owner_id) {
            return true;
        }

        return $workspace->team->users()
            ->where('user_id', $user->id)
            ->wherePivotIn('role', ['owner', 'admin'])
            ->exists();
    }
}

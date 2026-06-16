<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Collection;
use App\Models\User;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('workspace.{workspaceId}', function (User $user, $workspaceId) {
    // Check if user belongs to the team of the workspace
    if ($user->teams()->whereHas('workspaces', function ($query) use ($workspaceId) {
        $query->where('id', $workspaceId);
    })->exists()) {
        return true;
    }

    // Check if user has any shared collections/items in this workspace
    // This mirrors the WorkspacePolicy::view logic
    return $user->permittedCollections()->where('workspace_id', $workspaceId)->exists() ||
           $user->permittedMockServers()->where('workspace_id', $workspaceId)->exists();
});

<?php

namespace App\Policies;

use App\Models\Request as RequestModel;
use App\Models\User;

class RequestPolicy
{
    public function delete(User $user, RequestModel $request): bool
    {
        // Owner can always delete
        if ($user->id === $request->user_id) {
            return true;
        }
        
        // Team members of the workspace can also delete
        $workspace = $request->collection?->workspace;
        if ($workspace) {
            return $user->teams()->where('teams.id', $workspace->team_id)->exists();
        }
        
        return false;
    }
}

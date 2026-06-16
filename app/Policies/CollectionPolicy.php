<?php

namespace App\Policies;

use App\Models\Collection;
use App\Models\User;

class CollectionPolicy
{
    public function view(User $user, Collection $collection): bool
    {
        // 1. Owner
        if ($user->id === $collection->user_id) {
            return true;
        }

        // 2. Workspace Team Member (View access)
        if ($collection->workspace->team->users()->where('user_id', $user->id)->exists()) {
            return true;
        }

        // 3. Explicit Permission (or Ancestor Permission)
        return $this->hasPermission($user, $collection, ['view', 'edit']);
    }

    public function update(User $user, Collection $collection): bool
    {
        // 1. Owner
        if ($user->id === $collection->user_id) {
            return true;
        }

        // 2. Workspace Admin/Editor
        if ($collection->workspace->team->users()
            ->where('user_id', $user->id)
            ->wherePivotIn('role', ['owner', 'admin', 'editor'])
            ->exists()) {
            return true;
        }

        // 3. Explicit Permission (Edit only)
        return $this->hasPermission($user, $collection, ['edit']);
    }

    public function delete(User $user, Collection $collection): bool
    {
        // Only Owner can delete
        return $user->id === $collection->user_id;
    }

    private function hasPermission(User $user, Collection $collection, array $scopes): bool
    {
        // Check direct permission
        if ($collection->permissions()
            ->where('user_id', $user->id)
            ->whereIn('permission', $scopes)
            ->exists()) {
            return true;
        }

        // Check ancestors
        $ancestor = $collection->parent;
        while ($ancestor) {
            if ($ancestor->permissions()
                ->where('user_id', $user->id)
                ->whereIn('permission', $scopes)
                ->exists()) {
                return true;
            }
            $ancestor = $ancestor->parent;
        }

        return false;
    }
}

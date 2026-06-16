<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Models\Collection;
use App\Models\MockServer;
use App\Events\SharedItemUpdated;
use Illuminate\Support\Facades\Auth;

class NotificationService
{
    public function notifySharedUsers($item, $type)
    {
        $actor = Auth::user();
        $sharedUsers = $this->getSharedUsers($item);
        
        $workspaceId = $item->workspace_id ?? null;
        if (!$workspaceId) {
            if ($item instanceof \App\Models\Request) $workspaceId = $item->collection?->workspace_id;
            if ($item instanceof \App\Models\MockEndpoint) $workspaceId = $item->server?->workspace_id;
            if ($item instanceof \App\Models\MockResponse) $workspaceId = $item->endpoint?->server?->workspace_id;
        }

        foreach ($sharedUsers as $user) {
            // Don't notify the person who made the change
            if ($actor && $user->id === $actor->id) {
                continue;
            }

            $notification = Notification::create([
                'user_id' => $user->id,
                'actor_id' => $actor ? $actor->id : null,
                'type' => $type,
                'auditable_type' => get_class($item),
                'auditable_id' => $item->id,
                'workspace_id' => $workspaceId,
                'data' => [
                    'actor_name' => $actor ? $actor->name : 'System',
                    'item_name' => $item->name ?? $item->uuid ?? 'Item',
                    'item_type' => strtolower(class_basename($item)),
                    'message' => $this->formatMessage($actor, $item, $type)
                ]
            ]);

            // Broadcast real-time event
            if (config('app.broadcast_enabled')) {
                broadcast(new SharedItemUpdated($workspaceId, $notification->load('actor')));
            }
        }
    }

    protected function getSharedUsers($item)
    {
        $workspace = null;
        $users = collect();

        // 1. Find Workspace
        if ($item instanceof \App\Models\Workspace) {
            $workspace = $item;
        } elseif ($item->workspace_id) {
            $workspace = \App\Models\Workspace::find($item->workspace_id);
        } elseif ($item instanceof \App\Models\Request) {
            $workspace = $item->collection?->workspace;
        } elseif ($item instanceof \App\Models\MockEndpoint) {
            $workspace = $item->server?->workspace;
        } elseif ($item instanceof \App\Models\MockResponse) {
            $workspace = $item->endpoint?->server?->workspace;
        }

        if ($workspace && $workspace->team) {
            $users = $users->concat($workspace->team->users);
        }

        // 2. Add Direct Shares
        if ($item instanceof Collection) {
            $root = $item->rootAncestor();
            $users = $users->concat($root->permittedUsers);
        } elseif ($item instanceof \App\Models\Request) {
            if ($item->collection) {
                $root = $item->collection->rootAncestor();
                $users = $users->concat($root->permittedUsers);
            }
        } elseif ($item instanceof MockServer) {
            $users = $users->concat($item->permittedUsers);
        } elseif ($item instanceof \App\Models\MockEndpoint) {
            $users = $users->concat($item->server->permittedUsers);
        } elseif ($item instanceof \App\Models\MockResponse) {
            $users = $users->concat($item->endpoint->server->permittedUsers);
        }

        return $users->unique('id');
    }

    protected function formatMessage($actor, $item, $type)
    {
        $actorName = $actor ? $actor->name : 'Someone';
        $itemName = $item->name ?? 'an item';
        $itemType = strtolower(class_basename($item));

        switch ($type) {
            case 'created':
                return "{$actorName} added a new {$itemType}: \"{$itemName}\"";
            case 'updated':
                return "{$actorName} updated {$itemType}: \"{$itemName}\"";
            case 'deleted':
                return "{$actorName} deleted {$itemType}: \"{$itemName}\"";
            default:
                return "{$actorName} modified {$itemType}: \"{$itemName}\"";
        }
    }
}

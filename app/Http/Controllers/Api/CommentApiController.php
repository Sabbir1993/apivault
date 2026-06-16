<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Request as ApiRequest;
use App\Models\Workspace;
use App\Events\CommentCreated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommentApiController extends Controller
{
    public function index(Workspace $workspace, $apiRequest)
    {
        $apiRequest = ApiRequest::findOrFail($apiRequest);
        $comments = $apiRequest->comments()
            ->with('user')
            ->whereNull('parent_id')
            ->with(['replies' => function($query) {
                $query->with('user')->oldest();
            }])
            ->oldest()
            ->get();

        return response()->json($comments);
    }

    public function store(Request $request, Workspace $workspace, $apiRequest)
    {
        $apiRequest = ApiRequest::with('collection')->findOrFail($apiRequest);
        $validated = $request->validate([
            'content' => 'required|string',
            'parent_id' => 'nullable|exists:comments,id'
        ]);

        $comment = $apiRequest->comments()->create([
            'user_id' => Auth::id(),
            'content' => $validated['content'],
            'parent_id' => $validated['parent_id'] ?? null
        ]);

        $comment->load('user');

        // Identify users to notify:
        // 1. Root Collection Owner
        // 2. Users with explicit permissions on root collection
        // 3. Team members of the workspace
        
        $rootCollection = $apiRequest->collection->rootAncestor();
        $notifierIds = collect();
        
        // Root Owner
        $notifierIds->push($rootCollection->user_id);
        
        // Permitted Users
        $permittedUserIds = $rootCollection->permissions()->pluck('user_id');
        $notifierIds = $notifierIds->concat($permittedUserIds);
        
        // Team Members
        if ($workspace->team_id) {
            $teamUserIds = $workspace->team->users()->pluck('users.id');
            $notifierIds = $notifierIds->concat($teamUserIds);
        }
        
        // Unique, excluding current user and nulls
        $userIdsToNotify = $notifierIds->unique()
            ->filter(fn($id) => $id && (int) $id !== (int) Auth::id())
            ->values();

        foreach ($userIdsToNotify as $userId) {
            $notification = \App\Models\Notification::create([
                'user_id' => $userId,
                'actor_id' => Auth::id(),
                'type' => 'comment_created',
                'auditable_type' => ApiRequest::class,
                'auditable_id' => $apiRequest->id,
                'workspace_id' => $workspace->id,
                'data' => [
                    'comment_id' => $comment->id,
                    'request_name' => $apiRequest->name,
                    'content' => \Illuminate\Support\Str::limit($comment->content, 50),
                    'message' => Auth::user()->name . ' commented on request "' . $apiRequest->name . '": ' . \Illuminate\Support\Str::limit($comment->content, 30)
                ]
            ]);

            // Broadcast the notification in real-time
            broadcast(new \App\Events\SharedItemUpdated($workspace->id, $notification));
        }

        broadcast(new CommentCreated($comment, $workspace->id));

        return response()->json($comment);
    }

    public function destroy(Workspace $workspace, $requestId, $commentId)
    {
        $comment = Comment::findOrFail($commentId);

        if ($comment->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $comment->delete();

        broadcast(new \App\Events\CommentDeleted($comment->id, $requestId, $workspace->id));

        return response()->json(null, 204);
    }
}

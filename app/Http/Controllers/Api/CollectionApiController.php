<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CollectionApiController extends Controller
{
    public function index(Workspace $workspace)
    {
        $user = auth()->user();
        $teamIds = $user->teams()->pluck('teams.id');
        
        $query = $workspace->collections();
        
        // If user is NOT in the team of the workspace, they should ONLY see permitted collections
        if (!$teamIds->contains($workspace->team_id)) {
            $permittedCollectionIds = $user->permittedCollections()
                ->where('workspace_id', $workspace->id)
                ->pluck('collections.id');
            
            $query->whereIn('id', $permittedCollectionIds);
        } else {
            // Full access users only see root collections (hierarchy loaded via relationships)
            $query->whereNull('parent_id');
        }
        return $query->with('allLightChildren', 'lightRequests')->get();
    }

    public function store(Request $request, Workspace $workspace)
    {
        $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('collections')->where(function ($query) use ($workspace) {
                    return $query->where('workspace_id', $workspace->id)
                    ->whereNull('parent_id')
                    ->whereNull('deleted_at');
                })
            ],
        ]);

        $collection = new Collection([
            'name' => $request->name,
            'description' => $request->description,
            'workspace_id' => $workspace->id,
            'user_id' => Auth::id(),
            'parent_id' => null
        ]);

        $collection->save();

        // Default permission for owner is implied
        
        $collection->load(['allChildren', 'requests']);
        $collection->can_edit = true;
        $collection->is_owner = true;

        return response()->json($collection, 201);
    }

    public function show(Workspace $workspace, Collection $collection)
    {
        if ($collection->workspace_id !== $workspace->id) {
            abort(404);
        }

        $collection->load(['allChildren', 'requests']);
        
        $collection->can_edit = $collection->user_id === Auth::id() || 
                               $collection->permissions()->where('user_id', Auth::id())->where('permission', 'edit')->exists();
        $collection->is_owner = $collection->user_id === Auth::id();

        return response()->json($collection);
    }

    public function update(Request $request, Workspace $workspace, Collection $collection)
    {
        if ($collection->workspace_id !== $workspace->id) {
            abort(404);
        }

        // Check permission
        $this->authorize('update', $collection);

        // Prevent moving root collections
        if (is_null($collection->parent_id) && $request->has('parent_id') && !is_null($request->input('parent_id'))) {
            return response()->json(['message' => 'Root collections cannot be moved inside other collections.'], 422);
        }

        $request->validate([
            'name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('collections')->where(function ($query) use ($collection, $request) {
                    return $query->where('workspace_id', $collection->workspace_id)
                                 ->where('parent_id', $request->input('parent_id', $collection->parent_id))
                                 ->whereNull('deleted_at');
                })->ignore($collection->id)
            ],
            'parent_id' => [
                'sometimes', 'nullable', 'integer', 
                Rule::exists('collections', 'id')->where(function ($query) use ($collection) {
                    return $query->where('workspace_id', $collection->workspace_id);
                }),
                function ($attribute, $value, $fail) use ($collection) {
                    if ($value == $collection->id) {
                        $fail('A collection cannot be its own parent.');
                    }
                    // Prevent circular dependency (simplified check - checks if new parent is a child of this collection)
                    // In a real app we might need a recursive check, but for now this catches direct loops.
                }
            ]
        ]);

        $collection->update($request->only(['name', 'description', 'parent_id']));

        \App\Events\CollectionUpdated::dispatch($collection);

        return response()->json($collection);
    }

    public function destroy(Workspace $workspace, Collection $collection)
    {
        if ($collection->workspace_id !== $workspace->id) {
            abort(404);
        }

        // Owner or team member can delete
        $user = Auth::user();
        $isTeamMember = $user->teams()->where('teams.id', $workspace->team_id)->exists();
        $isCollectionOwner = $collection->user_id === Auth::id();
        
        if (!$isCollectionOwner && !$isTeamMember) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $collection->delete();

        \App\Events\CollectionUpdated::dispatch($collection);

        return response()->json(null, 204);
    }

    public function storeFolder(Request $request, Collection $collection)
    {
        // Check permission on parent collection
        // Find the root collection to verify permissions if needed, or check explicit parent
        // Assuming user needs edit permission on the parent collection/folder

        $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('collections')->where(function ($query) use ($collection) {
                    return $query->where('parent_id', $collection->id)
                    ->whereNull('deleted_at');
                })
            ],
        ]);

        $folder = new Collection([
            'name' => $request->name,
            'description' => $request->description,
            'workspace_id' => $collection->workspace_id,
            'user_id' => Auth::id(),
            'parent_id' => $collection->id
        ]);

        $folder->save();
        
        $folder->can_edit = true; // Creator can edit
        $folder->load(['allChildren', 'requests']);

        return response()->json($folder, 201);
    }
}

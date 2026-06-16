<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\CollectionPermission;
use App\Models\User;
use Illuminate\Http\Request;

class CollectionPermissionController extends Controller
{
    public function index(Request $request, Collection $collection)
    {
        if ($request->user()->id !== $collection->user_id) {
            abort(403, 'Only the collection owner can view permissions.');
        }

        return $collection->permissions()->with('user')->get();
    }

    public function store(Request $request, Collection $collection)
    {
        if ($request->user()->id !== $collection->user_id) {
            abort(403, 'Only the collection owner can share this collection.');
        }

        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
            'permission' => 'required|in:view,edit',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user->id === $collection->user_id) {
            return response()->json(['message' => 'User is already the owner.'], 422);
        }

        // 1. Check if user already has permission on any ancestor
        $ancestor = $collection->parent;
        while ($ancestor) {
            if ($ancestor->permissions()->where('user_id', $user->id)->exists()) {
                return response()->json(['message' => 'User already has access via a parent collection.'], 422);
            }
            $ancestor = $ancestor->parent;
        }

        // 2. Remove permissions from any descendants (since this new permission will cover them)
        // We need a recursive way to get all children IDs.
        // Assuming 'allChildren' relationship exists and is recursive or we can just fetch all descendants.
        // Let's use a helper to get all descendant IDs.
        $descendantIds = $this->getAllDescendantIds($collection);
        
        if (!empty($descendantIds)) {
            CollectionPermission::whereIn('collection_id', $descendantIds)
                ->where('user_id', $user->id)
                ->delete();
        }

        $permission = $collection->permissions()->updateOrCreate(
            ['user_id' => $user->id],
            ['permission' => $validated['permission']]
        );

        return response()->json($permission->load('user'), 201);
    }

    private function getAllDescendantIds(Collection $collection)
    {
        $ids = [];
        foreach ($collection->children as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $this->getAllDescendantIds($child));
        }
        return $ids;
    }

    public function destroy(Request $request, Collection $collection, CollectionPermission $permission)
    {
        if ($request->user()->id !== $collection->user_id) {
            abort(403, 'Only the collection owner can revoke permissions.');
        }

        $permission->delete();
        return response()->noContent();
    }
}

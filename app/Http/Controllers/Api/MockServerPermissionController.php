<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MockServer;
use App\Models\MockServerPermission;
use App\Models\User;
use Illuminate\Http\Request;

class MockServerPermissionController extends Controller
{
    public function index(Request $request, MockServer $mockServer)
    {
        if ($request->user()->id !== $mockServer->user_id) {
            abort(403, 'Only the mock server owner can view permissions.');
        }

        return $mockServer->permissions()->with('user')->get();
    }

    public function store(Request $request, MockServer $mockServer)
    {
        if ($request->user()->id !== $mockServer->user_id) {
            abort(403, 'Only the mock server owner can share this server.');
        }

        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
            'permission' => 'required|in:view,edit',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user->id === $mockServer->user_id) {
            return response()->json(['message' => 'User is already the owner.'], 422);
        }

        $permission = $mockServer->permissions()->updateOrCreate(
            ['user_id' => $user->id],
            ['permission' => $validated['permission']]
        );

        return response()->json($permission->load('user'), 201);
    }

    public function destroy(Request $request, MockServer $mockServer, MockServerPermission $permission)
    {
        if ($request->user()->id !== $mockServer->user_id) {
            abort(403, 'Only the mock server owner can revoke permissions.');
        }

        $permission->delete();
        return response()->noContent();
    }
}

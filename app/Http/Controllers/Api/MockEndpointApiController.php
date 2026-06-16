<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MockEndpoint;
use App\Models\MockServer;
use Illuminate\Http\Request;

class MockEndpointApiController extends Controller
{
    public function index(Request $request, MockServer $mockServer)
    {
        $user = auth()->user();
        
        if (!$mockServer->canAccess($user)) {
            abort(403, 'You do not have access to this mock server.');
        }
        
        $endpoints = $mockServer->endpoints()->orderBy('created_at', 'asc')->get();
        return response()->json($endpoints);
    }

    public function store(Request $request, MockServer $mockServer)
    {
        $user = auth()->user();
        
        if (!$mockServer->canEdit($user)) {
            abort(403, 'You do not have permission to create endpoints on this mock server.');
        }

        $validated = $request->validate([
            'method' => 'required|in:GET,POST,PUT,PATCH,DELETE,HEAD,OPTIONS',
            'path' => 'required|string|regex:/^\//', // Must start with /
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        // Check uniqueness of method+path
        $exists = $mockServer->endpoints()
            ->where('method', $validated['method'])
            ->where('path', $validated['path'])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Endpoint with this method and path already exists'], 422);
        }

        $endpoint = $mockServer->endpoints()->create(array_merge($validated, [
            'user_id' => $user->id
        ]));

        return response()->json($endpoint, 201);
    }

    public function show(MockServer $mockServer, MockEndpoint $mockEndpoint)
    {
        $user = auth()->user();
        
        if ($mockEndpoint->mock_server_id !== $mockServer->id) {
            abort(404);
        }
        
        if (!$mockServer->canAccess($user)) {
            abort(403, 'You do not have access to this endpoint.');
        }
        
        return response()->json($mockEndpoint->load('responses'));
    }

    public function update(Request $request, MockServer $mockServer, MockEndpoint $mockEndpoint)
    {
        $user = auth()->user();
        
        if ($mockEndpoint->mock_server_id !== $mockServer->id) {
            abort(404);
        }
        
        if (!$mockServer->canEdit($user)) {
            abort(403, 'You do not have permission to edit this endpoint.');
        }

        $validated = $request->validate([
            'method' => 'in:GET,POST,PUT,PATCH,DELETE,HEAD,OPTIONS',
            'path' => 'string|regex:/^\//',
            'name' => 'string|max:255',
            'description' => 'nullable|string'
        ]);

        $mockEndpoint->update($validated);

        return response()->json($mockEndpoint);
    }

    public function destroy(MockServer $mockServer, MockEndpoint $mockEndpoint)
    {
        $user = auth()->user();
        
        if ($mockEndpoint->mock_server_id !== $mockServer->id) {
            abort(404);
        }
        
        // Server owner or workspace owner can delete any endpoint
        // Endpoint owner can delete their own endpoint
        $isServerOwner = $mockServer->user_id === $user->id;
        $teamIds = $user->teams()->pluck('teams.id');
        $isTeamMember = $teamIds->contains($mockServer->workspace->team_id);
        $isEndpointOwner = $mockEndpoint->user_id === $user->id;
        
        if (!$isServerOwner && !$isTeamMember && !$isEndpointOwner) {
            abort(403, 'You do not have permission to delete this endpoint.');
        }

        $mockEndpoint->delete();

        return response()->json(['message' => 'Endpoint deleted']);
    }
}

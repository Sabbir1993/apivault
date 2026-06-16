<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MockServer;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class MockServerApiController extends Controller
{
    public function index(Workspace $workspace)
    {
        $user = auth()->user();
        $teamIds = $user->teams()->pluck('teams.id');
        
        $query = $workspace->mockServers();
        
        // If user is NOT in the team of the workspace, they should ONLY see permitted servers
        if (!$teamIds->contains($workspace->team_id)) {
            $permittedServerIds = $user->permittedMockServers()
                ->where('workspace_id', $workspace->id)
                ->pluck('mock_servers.id');
            
            $query->whereIn('id', $permittedServerIds);
        }
        
        return $query->with(['owner', 'endpoints', 'permissions'])->orderBy('created_at', 'desc')->get();
    }

    public function store(Request $request, Workspace $workspace)
    {
        $this->authorize('update', $workspace);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('mock_servers')->where(function ($query) use ($workspace) {
                    return $query->where('workspace_id', $workspace->id);
                }),
            ],
            'description' => 'nullable|string',
            'is_public' => 'boolean'
        ]);

        $mock = $workspace->mockServers()->create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_public' => $validated['is_public'] ?? false,
        ]);

        return response()->json($mock->load('owner'), 201);
    }

    public function show(Workspace $workspace, MockServer $mockServer)
    {
        $user = auth()->user();
        
        // Check if user has access
        if (!$mockServer->canAccess($user)) {
            abort(403, 'You do not have access to this mock server.');
        }
        
        return $mockServer->load(['owner', 'endpoints.responses', 'permissions.user']);
    }

    public function update(Request $request, Workspace $workspace, MockServer $mockServer)
    {
        $user = auth()->user();
        
        if (!$mockServer->canEdit($user)) {
            abort(403, 'You do not have permission to edit this mock server.');
        }

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('mock_servers')->where(function ($query) use ($workspace) {
                    return $query->where('workspace_id', $workspace->id);
                })->ignore($mockServer->id),
            ],
            'description' => 'nullable|string',
            'is_public' => 'boolean'
        ]);

        $mockServer->update($validated);

        return response()->json($mockServer->load('owner'));
    }

    public function destroy(Workspace $workspace, MockServer $mockServer)
    {
        $user = auth()->user();
        
        if (!$mockServer->canEdit($user)) {
            abort(403, 'You do not have permission to delete this mock server.');
        }

        $mockServer->delete();

        return response()->json(['message' => 'Mock server deleted']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkspaceApiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $teamIds = $user->teams()->pluck('teams.id');
        
        // Workspaces from teams
        $query = Workspace::whereIn('team_id', $teamIds);
        
        // Workspaces from permitted collections
        $permittedWorkspaceIds = $user->permittedCollections()->pluck('workspace_id')->unique();
        
        if ($permittedWorkspaceIds->isNotEmpty()) {
            $query->orWhereIn('id', $permittedWorkspaceIds);
        }
        
        return $query->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'team_id' => 'required|exists:teams,id',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('workspaces')->where(function ($query) use ($request) {
                    return $query->where('team_id', $request->team_id);
                }),
            ],
            'description' => 'nullable|string',
            'visibility' => 'required|in:team,private',
        ]);

        $workspace = Workspace::create($validated);
        return response()->json($workspace, 201);
    }

    public function show(Workspace $workspace)
    {
        return $workspace;
    }

    public function update(Request $request, Workspace $workspace)
    {
        $this->authorize('update', $workspace);
        $workspace->update($request->validate([
            'name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('workspaces')->where(function ($query) use ($workspace) {
                    return $query->where('team_id', $workspace->team_id);
                })->ignore($workspace->id),
            ],
            'description' => 'nullable|string',
            'visibility' => 'sometimes|in:team,private',
        ]));

        return $workspace;
    }

    public function destroy(Workspace $workspace)
    {
        $this->authorize('delete', $workspace);
        $workspace->delete();
        return response()->noContent();
    }
}

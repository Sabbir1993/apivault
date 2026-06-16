<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $teams = $user->teams()->with(['workspaces.collections' => function ($q) {
            $q->withCount('requests')->with('permissions');
        }])->get();
        
        // Get workspaces where user has permitted collections but is NOT in the team
        $permittedWorkspaceIds = $user->permittedCollections()->pluck('workspace_id')->unique();
        
        // Filter out workspaces that are already in the teams list to avoid duplicates
        $teamWorkspaceIds = $teams->pluck('workspaces')->flatten()->pluck('id');
        $sharedWorkspaceIds = $permittedWorkspaceIds->diff($teamWorkspaceIds);
        
        $sharedWorkspaces = Workspace::whereIn('id', $sharedWorkspaceIds)->with(['team', 'collections' => function ($q) {
            $q->withCount('requests')->with('permissions');
        }])->get();

        // Calculate member counts
        $teams->each(function ($team) {
            $team->workspaces->each(function ($workspace) {
                $workspace->member_count = $workspace->collections->flatMap->permissions->pluck('user_id')->unique()->count();
            });
        });

        $sharedWorkspaces->each(function ($workspace) {
            $workspace->member_count = $workspace->collections->flatMap->permissions->pluck('user_id')->unique()->count();
        });

        // Analytics
        $requestLogs = \App\Models\RequestLog::where('user_id', $user->id);
        
        // Calculate total saved requests in collections
        $totalRequests = $teams->flatMap->workspaces->flatMap->collections->sum('requests_count') + 
                         $sharedWorkspaces->flatMap->collections->sum('requests_count');
        
        $totalWorkspaces = $teams->flatMap->workspaces->count() + $sharedWorkspaces->count();
        $totalEnvironments = $user->environments()->count();

        $recentActivity = $requestLogs->with('workspace')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        return view('dashboard', compact('teams', 'sharedWorkspaces', 'totalRequests', 'totalWorkspaces', 'totalEnvironments', 'recentActivity'));
    }

    public function show(Workspace $workspace)
    {
        $this->authorize('view', $workspace);
        $workspace->load(['collections.children', 'collections.requests']);
        $canEdit = auth()->user()->can('update', $workspace);
        return view('workspaces.show', compact('workspace', 'canEdit'));
    }
}

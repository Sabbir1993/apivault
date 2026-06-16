<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Environment;
use App\Models\Variable;
use App\Models\Workspace;
use Illuminate\Http\Request;

class VariableApiController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->variables;
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'is_secret' => 'boolean',
            'environment_id' => 'nullable|exists:environments,id',
            'workspace_id' => 'nullable|exists:workspaces,id',
            'collection_id' => 'nullable|exists:collections,id',
            'request_id' => 'nullable|exists:requests,id',
        ]);

        $variable = $request->user()->variables()->create($validated);
        
        return response()->json($variable, 201);
    }

    public function update(Request $request, Variable $variable)
    {
        $this->authorize('update', $variable);
        
        $validated = $request->validate([
            'key' => 'sometimes|string|max:255',
            'value' => 'nullable|string',
            'is_secret' => 'boolean',
        ]);

        $variable->update($validated);
        return $variable;
    }

    public function destroy(Variable $variable)
    {
        $this->authorize('delete', $variable);
        $variable->delete();
        return response()->noContent();
    }
}

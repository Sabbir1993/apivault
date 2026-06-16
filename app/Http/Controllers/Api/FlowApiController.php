<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Flow;
use App\Models\FlowLog;
use Illuminate\Http\Request;

class FlowApiController extends Controller
{
    public function index(Request $request, $workspaceId)
    {
        $query = Flow::where('workspace_id', $workspaceId);
        if ($request->collection_id) {
            $query->where('collection_id', $request->collection_id);
        }
        return $query->get();
    }

    public function store(Request $request, $workspaceId)
    {
        $validated = $request->validate([
            'collection_id' => 'nullable|exists:collections,id',
            'name' => 'required|string|max:255',
            'flow_data' => 'nullable|array',
        ]);

        $flow = Flow::create([
            'workspace_id' => $workspaceId,
            'collection_id' => $validated['collection_id'] ?? null,
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'flow_data' => $validated['flow_data'] ?? [],
        ]);

        return response()->json($flow, 201);
    }

    public function show($workspaceId, Flow $flow)
    {
        return $flow;
    }

    public function update(Request $request, $workspaceId, Flow $flow)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'flow_data' => 'sometimes|nullable|array',
        ]);

        $flow->update($validated);

        return response()->json($flow);
    }

    public function destroy($workspaceId, Flow $flow)
    {
        $flow->delete();
        return response()->json(null, 204);
    }

    public function storeLog(Request $request, Flow $flow)
    {
        $validated = $request->validate([
            'duration' => 'required|integer',
            'status' => 'required|string',
            'detail_logs' => 'required|array',
        ]);

        $log = $flow->logs()->create([
            'user_id' => $request->user()->id,
            'duration' => $validated['duration'],
            'status' => $validated['status'],
            'detail_logs' => $validated['detail_logs'],
        ]);

        return response()->json($log, 201);
    }
}

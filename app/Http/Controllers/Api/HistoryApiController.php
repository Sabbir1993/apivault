<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RequestLog;
use Illuminate\Http\Request;

class HistoryApiController extends Controller
{
    public function index(Request $request)
    {
        $workspaceId = $request->input('workspace_id');
        
        $query = RequestLog::with(['request', 'user'])
            ->where('user_id', $request->user()->id);
        
        if ($workspaceId) {
            $query->where('workspace_id', $workspaceId);
        }
        
        $history = $query->orderBy('created_at', 'desc')
            ->limit(30)
            ->get();
        
        return response()->json($history);
    }
    
    public function show($id)
    {
        $log = RequestLog::with(['request', 'user'])
            ->where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();
        
        return response()->json($log);
    }
    
    public function clear(Request $request)
    {
        $workspaceId = $request->input('workspace_id');
        
        $query = RequestLog::where('user_id', $request->user()->id);
        
        if ($workspaceId) {
            $query->where('workspace_id', $workspaceId);
        }
        
        $query->delete();
        
        return response()->json(['message' => 'History cleared successfully']);
    }
}

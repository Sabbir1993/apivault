<?php

namespace App\Http\Controllers;

use App\Models\FullCheckResult;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class FullCheckController extends Controller
{
    public function index()
    {
        $results = FullCheckResult::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('fullcheck.index', compact('results'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => 'required|url',
            'status' => 'required|string',
            'performance_score' => 'required|integer',
            'seo_score' => 'required|integer',
            'orientation_score' => 'required|integer',
            'network_score' => 'required|integer',
            'accessibility_score' => 'required|integer',
            'best_practices_score' => 'required|integer',
            'overall_score' => 'required|integer',
            'report_data' => 'required|array',
        ]);

        $result = FullCheckResult::create([
            ...$validated,
            'user_id' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }

    public function show(FullCheckResult $fullCheckResult): JsonResponse
    {
        if ($fullCheckResult->user_id !== Auth::id()) {
            abort(403);
        }

        return response()->json([
            'success' => true,
            'data' => $fullCheckResult
        ]);
    }

    public function destroy(FullCheckResult $fullCheckResult): JsonResponse
    {
        if ($fullCheckResult->user_id !== Auth::id()) {
            abort(403);
        }

        $fullCheckResult->delete();

        return response()->json([
            'success' => true,
            'message' => 'Result deleted successfully'
        ]);
    }
}

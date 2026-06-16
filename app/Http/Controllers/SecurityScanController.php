<?php

namespace App\Http\Controllers;

use App\Models\SecurityScanResult;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SecurityScanController extends Controller
{
    /**
     * Store a new security scan result.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'workspace_id' => 'required|exists:workspaces,id',
            'collection_id' => 'nullable|exists:collections,id',
            'request_id' => 'nullable|exists:requests,id',
            'scan_name' => 'nullable|string|max:255',
            'target_url' => 'nullable|string|max:2048',
            'method' => 'nullable|string|max:10',
            'total_tests' => 'required|integer|min:0',
            'passed_tests' => 'required|integer|min:0',
            'failed_tests' => 'required|integer|min:0',
            'critical_count' => 'required|integer|min:0',
            'high_count' => 'required|integer|min:0',
            'medium_count' => 'required|integer|min:0',
            'low_count' => 'required|integer|min:0',
            'owasp_coverage' => 'nullable|array',
            'results_data' => 'nullable|string',
            'remediation_summary' => 'nullable|array',
        ]);

        // Calculate score and grade
        $score = SecurityScanResult::calculateScore(
            $validated['passed_tests'],
            $validated['total_tests'],
            $validated['critical_count'],
            $validated['high_count'],
            $validated['medium_count'],
            $validated['low_count']
        );
        $grade = SecurityScanResult::calculateGrade($score);

        $scanResult = SecurityScanResult::create([
            ...$validated,
            'user_id' => auth()->id(),
            'scan_date' => now(),
            'score' => $score,
            'grade' => $grade,
        ]);

        return response()->json([
            'success' => true,
            'data' => $scanResult,
            'message' => 'Security scan results saved successfully.',
        ], 201);
    }

    /**
     * List security scan results with filters.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SecurityScanResult::query()
            ->with(['workspace:id,name', 'collection:id,name', 'user:id,name'])
            ->orderBy('scan_date', 'desc');

        // Apply filters
        if ($request->has('workspace_id')) {
            $query->where('workspace_id', $request->workspace_id);
        }
        if ($request->has('collection_id')) {
            $query->where('collection_id', $request->collection_id);
        }
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->has('from_date')) {
            $query->where('scan_date', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->where('scan_date', '<=', $request->to_date);
        }
        if ($request->has('grade')) {
            $query->where('grade', $request->grade);
        }

        $results = $query->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    /**
     * Get a specific scan result.
     */
    public function show(SecurityScanResult $securityScanResult): JsonResponse
    {
        $securityScanResult->load(['workspace:id,name', 'collection:id,name', 'request:id,name', 'user:id,name']);

        return response()->json([
            'success' => true,
            'data' => $securityScanResult,
        ]);
    }

    /**
     * Get aggregated statistics.
     */
    public function stats(Request $request): JsonResponse
    {
        $query = SecurityScanResult::query();

        // Apply filters
        if ($request->has('workspace_id')) {
            $query->where('workspace_id', $request->workspace_id);
        }
        if ($request->has('from_date')) {
            $query->where('scan_date', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->where('scan_date', '<=', $request->to_date);
        }

        $stats = [
            'total_scans' => $query->count(),
            'average_score' => round($query->avg('score') ?? 0, 2),
            'grade_distribution' => [
                'A' => (clone $query)->where('grade', 'A')->count(),
                'B' => (clone $query)->where('grade', 'B')->count(),
                'C' => (clone $query)->where('grade', 'C')->count(),
                'D' => (clone $query)->where('grade', 'D')->count(),
                'F' => (clone $query)->where('grade', 'F')->count(),
            ],
            'severity_totals' => [
                'critical' => $query->sum('critical_count'),
                'high' => $query->sum('high_count'),
                'medium' => $query->sum('medium_count'),
                'low' => $query->sum('low_count'),
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Delete a scan result.
     */
    public function destroy(SecurityScanResult $securityScanResult): JsonResponse
    {
        $securityScanResult->delete();

        return response()->json([
            'success' => true,
            'message' => 'Security scan result deleted successfully.',
        ]);
    }
}

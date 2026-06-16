<?php

namespace App\Http\Controllers;

use App\Models\Request;
use App\Models\RequestLog;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    /**
     * Get Top 15 Scanned Requests (Based on Security Score)
     */
    public function getTopRequests(HttpRequest $request)
    {
        $sortDir = $request->get('sort', 'asc');
        if (!in_array($sortDir, ['asc', 'desc'])) {
            $sortDir = 'asc';
        }

        // Logic: 
        // 1. Group by endpoint to get the target score (min or max) and aggregate stats (avg, sum).
        $targetScoreRaw = ($sortDir === 'asc') ? 'MIN(score)' : 'MAX(score)';
        
        $aggSub = \App\Models\SecurityScanResult::select(
            'target_url', 
            'method', 
            DB::raw("$targetScoreRaw as rep_score"),
            DB::raw('AVG(score) as avg_score'),
            DB::raw('SUM(total_tests) as total_tests_sum')
        )
        ->groupBy('target_url', 'method');

        // 2. Join and find the representative IDs. We use MAX(id) to pick the latest if multiple have the same score.
        // We group by endpoint here to satisfy strict SQL rules and identify the top 15 rep_ids.
        $topEndPoints = \App\Models\SecurityScanResult::from('security_scan_results as s')
            ->joinSub($aggSub, 'agg', function($join) {
                $join->on('s.target_url', '=', 'agg.target_url')
                     ->on('s.method', '=', 'agg.method')
                     ->on('s.score', '=', 'agg.rep_score');
            })
            ->select(
                's.target_url',
                's.method',
                DB::raw('MAX(s.id) as rep_id'),
                DB::raw('MAX(agg.avg_score) as avg_score_val'),
                DB::raw('MAX(agg.total_tests_sum) as total_tests_val'),
                DB::raw('MAX(s.score) as final_score')
            )
            ->groupBy('s.target_url', 's.method')
            ->orderBy('final_score', $sortDir)
            ->take(15)
            ->get();

        if ($topEndPoints->isEmpty()) {
            return response()->json([]);
        }

        // 3. Fetch full records with relations for these IDs
        $ids = $topEndPoints->pluck('rep_id');
        $fullRecords = \App\Models\SecurityScanResult::whereIn('id', $ids)
            ->with(['collection.parent.parent', 'workspace', 'user', 'request'])
            ->get()
            ->keyBy('id');

        // 4. Map back to the response format
        $stats = $topEndPoints->map(function ($stat) use ($fullRecords) {
            $scan = $fullRecords->get($stat->rep_id);
            if (!$scan) return null;

            $grade = \App\Models\SecurityScanResult::calculateGrade($scan->score);
            
            // Collection Path logic
            $collectionPath = $scan->collection ? $scan->collection->name : 'Ad-hoc';
            if ($scan->collection && $scan->collection->parent) {
                $parent = $scan->collection->parent;
                $path = [$scan->collection->name];
                while ($parent) {
                    array_unshift($path, $parent->name);
                    $parent = $parent->parent;
                }
                $collectionPath = implode(' / ', $path);
            }

            return [
                'id' => $scan->request_id,
                'method' => $scan->method,
                'url' => $scan->target_url,
                'user_name' => $scan->user ? $scan->user->name : 'Unknown',
                'collection_name' => $collectionPath,
                'workspace_name' => $scan->workspace ? $scan->workspace->name : 'Unknown',
                'total_tests' => $scan->total_tests, // Showing count for THIS specific representative scan
                'score' => round($scan->score, 1),
                'avg_score' => round($stat->avg_score_val, 1),
                'grade' => $grade,
                'breakdown' => [
                    'Critical' => $scan->critical_count,
                    'High' => $scan->high_count,
                    'Medium' => $scan->medium_count,
                    'Low' => $scan->low_count
                ]
            ];
        })->filter()->values();

        return response()->json($stats);
    }
}

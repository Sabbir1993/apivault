<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Collection;
use App\Models\AuditLog;
use App\Models\RequestLog;
use Illuminate\Support\Facades\DB;

class SystemDashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            if ($request->status === 'approved') {
                $query->where('is_approved', true);
            } elseif ($request->status === 'pending') {
                $query->where('is_approved', false);
            }
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(10);
        return view('admin.dashboard.users', compact('users'));
    }

    public function collections(Request $request)
    {
        // Stats for cards
        $totalCollections = Collection::whereNull('parent_id')->withTrashed()->count();
        $activeCollections = Collection::whereNull('parent_id')->count();

        // Only show parent collections
        $query = Collection::whereNull('parent_id')
            ->with(['owner', 'permittedUsers', 'children'])
            ->withCount('allChildren as total_directories')
            ->withCount('permittedUsers as shared_users_count');

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('owner')) {
            $query->whereHas('owner', function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->owner . '%');
            });
        }

        if ($request->filled('url')) {
            $query->where(function($q) use ($request) {
                $q->whereHas('requests', function($rq) use ($request) {
                    $rq->where('url', 'like', '%' . $request->url . '%');
                })->orWhereHas('allChildren', function($cq) use ($request) {
                    $cq->whereHas('requests', function($rq) use ($request) {
                        $rq->where('url', 'like', '%' . $request->url . '%');
                    });
                });
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');
        $dbSortable = ['name', 'created_at', 'total_directories', 'shared_users_count'];

        // For DB-sortable columns, sort at query level and paginate normally
        if (in_array($sortBy, $dbSortable)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
            $collections = $query->paginate(15)->withQueryString();

            // Compute total_requests_count for each collection on this page
            foreach ($collections as $collection) {
                $childIds = $this->getAllChildCollectionIds($collection);
                $allIds = array_merge([$collection->id], $childIds);
                $collection->total_requests_count = \App\Models\Request::whereIn('collection_id', $allIds)->count();
            }
        } else {
            // For total_requests_count: fetch all, compute, sort in PHP, then manually paginate
            $allCollections = $query->orderBy('created_at', 'desc')->get();

            foreach ($allCollections as $collection) {
                $childIds = $this->getAllChildCollectionIds($collection);
                $allIds = array_merge([$collection->id], $childIds);
                $collection->total_requests_count = \App\Models\Request::whereIn('collection_id', $allIds)->count();
            }

            $sorted = $sortDir === 'desc'
                ? $allCollections->sortByDesc('total_requests_count')
                : $allCollections->sortBy('total_requests_count');

            $page = $request->get('page', 1);
            $perPage = 15;
            $collections = new \Illuminate\Pagination\LengthAwarePaginator(
                $sorted->forPage($page, $perPage)->values(),
                $sorted->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        }

        return view('admin.dashboard.collections', compact('collections', 'totalCollections', 'activeCollections'));
    }

    private function getAllChildCollectionIds($collection)
    {
        $ids = [];
        foreach ($collection->children as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $this->getAllChildCollectionIds($child));
        }
        return $ids;
    }

    public function usageMatrix(Request $request)
    {
        // Apply user filters
        $userQuery = User::query();
        
        if ($request->filled('user_name')) {
            $userQuery->where('name', 'like', '%' . $request->user_name . '%');
        }
        
        if ($request->filled('email')) {
            $userQuery->where('email', 'like', '%' . $request->email . '%');
        }

        $filteredUsers = $userQuery->pluck('id');

        // 1. User Collection: parent collections (parent_id IS NULL) count per user
        $collectionCounts = Collection::whereNull('parent_id')
            ->whereIn('user_id', $filteredUsers)
            ->select('user_id', DB::raw('COUNT(*) as count'))
            ->groupBy('user_id')
            ->pluck('count', 'user_id');

        // 2. User Request: requests count per user
        $requestCounts = \App\Models\Request::whereIn('user_id', $filteredUsers)
            ->select('user_id', DB::raw('COUNT(*) as count'))
            ->groupBy('user_id')
            ->pluck('count', 'user_id');

        // 3. Request Init: request_logs count per user
        $requestInitCounts = RequestLog::whereIn('user_id', $filteredUsers)
            ->select('user_id', DB::raw('COUNT(*) as count'))
            ->groupBy('user_id')
            ->pluck('count', 'user_id');

        // 4. Workspace: count workspaces owned by user (through teams)
        $workspaceCounts = DB::table('workspaces')
            ->join('teams', 'workspaces.team_id', '=', 'teams.id')
            ->whereIn('teams.owner_id', $filteredUsers)
            ->whereNull('workspaces.deleted_at')
            ->select('teams.owner_id as user_id', DB::raw('COUNT(*) as count'))
            ->groupBy('teams.owner_id')
            ->pluck('count', 'user_id');

        // 4. Last activity time user wise
        $lastAuditActivityRaw = AuditLog::select('user_id', DB::raw('MAX(created_at) as last_activity'))
                                    ->whereIn('user_id', $filteredUsers)
                                    ->groupBy('user_id')
                                    ->get()->keyBy('user_id');
                                    
        $lastRequestActivityRaw = RequestLog::select('user_id', DB::raw('MAX(created_at) as last_activity'))
                                    ->whereIn('user_id', $filteredUsers)
                                    ->groupBy('user_id')
                                    ->get()->keyBy('user_id');

        // Build user data map
        $allUserIds = $collectionCounts->keys()
            ->merge($requestCounts->keys())
            ->merge($requestInitCounts->keys())
            ->merge($workspaceCounts->keys())
            ->unique();

        $users = User::whereIn('id', $allUserIds)->get()->keyBy('id');

        $matrixData = [];

        foreach ($allUserIds as $userId) {
            if (!isset($users[$userId])) continue;

            $user = $users[$userId];

            // Determine last activity
            $auditTime = isset($lastAuditActivityRaw[$userId]) ? $lastAuditActivityRaw[$userId]->last_activity : null;
            $reqTime = isset($lastRequestActivityRaw[$userId]) ? $lastRequestActivityRaw[$userId]->last_activity : null;
            
            if ($auditTime && $reqTime) {
                $lastActivity = max($auditTime, $reqTime);
            } else {
                $lastActivity = $auditTime ?: $reqTime;
            }

            $matrixData[] = [
                'user' => $user->name,
                'email' => $user->email,
                'collections' => $collectionCounts[$userId] ?? 0,
                'requests' => $requestCounts[$userId] ?? 0,
                'request_inits' => $requestInitCounts[$userId] ?? 0,
                'workspaces' => $workspaceCounts[$userId] ?? 0,
                'last_activity' => $lastActivity,
            ];
        }

        // Sort by last activity descending (most recent first)
        usort($matrixData, function($a, $b) {
            if ($a['last_activity'] === null && $b['last_activity'] === null) return 0;
            if ($a['last_activity'] === null) return 1;
            if ($b['last_activity'] === null) return -1;
            return strcmp($b['last_activity'], $a['last_activity']);
        });

        return view('admin.dashboard.usage', compact('matrixData'));
    }
}

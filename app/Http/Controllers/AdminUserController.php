<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class AdminUserController extends Controller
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
        return view('admin.users.index', compact('users'));
    }

    public function approve(User $user)
    {
        $user->update(['is_approved' => true]);
        return back()->with('success', 'User approved successfully.');
    }

    public function updateRole(Request $request, User $user)
    {
        $request->validate([
            'role' => 'required|in:Super Admin,User',
        ]);

        $user->update(['role' => $request->role]);
        return back()->with('success', 'User role updated successfully.');
    }

    public function toggleStatus(User $user)
    {
        // Prevent disabling self
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot disable your own account.');
        }

        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "User has been {$status}.");
    }

    public function activity(User $user)
    {
        // Fetch recent request logs (paginated, last 3 months)
        $requestLogs = \App\Models\RequestLog::with(['workspace', 'request.collection'])
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subMonths(3))
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        // Fetch recent audit logs
        $auditLogs = \App\Models\AuditLog::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        // Stats
        // Total Requests Owned: Requests in collections belonging to teams owned by the user
        $totalRequestsOwned = \App\Models\Request::whereHas('collection.workspace.team', function($q) use ($user) {
            $q->where('owner_id', $user->id);
        })->count();

        // Collections Owned: Collections in teams owned by the user, where parent_id is null
        $totalCollectionsOwned = \App\Models\Collection::whereHas('workspace.team', function($q) use ($user) {
            $q->where('owner_id', $user->id);
        })->whereNull('parent_id')->count();

        // Shared Collections: Collections in teams where user is a member but not owner, OR explicitly shared
        $teamSharedCollections = \App\Models\Collection::whereHas('workspace.team', function($q) use ($user) {
            $q->where('owner_id', '!=', $user->id)
              ->whereHas('users', function($q2) use ($user) {
                  $q2->where('users.id', $user->id);
              });
        })->whereNull('parent_id')->count();

        $explicitlySharedCollections = $user->permittedCollections()->count();
        
        $totalSharedCollections = $teamSharedCollections + $explicitlySharedCollections;

        // Total Request Hits
        $totalRequestHits = \App\Models\RequestLog::where('user_id', $user->id)->count();
        
        // For chart data (last 7 days requests)
        $chartData = \App\Models\RequestLog::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, count(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return view('admin.users.activity', compact('user', 'requestLogs', 'auditLogs', 'totalRequestsOwned', 'totalCollectionsOwned', 'totalSharedCollections', 'totalRequestHits', 'chartData'));
    }
    public function resetPassword(Request $request, User $user)
    {
        $request->validate([
            'password' => [
                'required', 
                'confirmed', 
                \Illuminate\Validation\Rules\Password::min(8)
                    ->mixedCase()
                    ->symbols()
                    ->uncompromised(),
                function ($attribute, $value, $fail) {
                    $sequences = ['0123456789', '9876543210', 'abcdefghijklmnopqrstuvwxyz', 'zyxwvutsrqponmlkjihgfedcba'];
                    $valueLower = strtolower($value);
                    foreach ($sequences as $seq) {
                        for ($i = 0; $i <= strlen($seq) - 3; $i++) {
                            if (str_contains($valueLower, substr($seq, $i, 3))) {
                                $fail('The password must not contain sequential characters.');
                                return;
                            }
                        }
                    }
                }
            ],
        ]);

        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($request->password)
        ]);

        return back()->with('success', 'Password reset successfully for ' . $user->name);
    }

    public function requestLogs(User $user)
    {
        $requestLogs = \App\Models\RequestLog::with(['workspace', 'request.collection'])
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subMonths(3))
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'data' => $requestLogs->map(function ($log) {
                return [
                    'id' => $log->id,
                    'method' => $log->method,
                    'url' => $log->url,
                    'root_collection' => $log->request?->collection?->rootAncestor()?->name ?? 'N/A',
                    'workspace' => $log->workspace?->name ?? 'N/A',
                    'time' => $log->created_at->diffForHumans(),
                    'request_headers' => $log->request_headers,
                    'request_body' => $log->request_body,
                ];
            }),
            'pagination' => [
                'current_page' => $requestLogs->currentPage(),
                'last_page' => $requestLogs->lastPage(),
                'per_page' => $requestLogs->perPage(),
                'total' => $requestLogs->total(),
                'from' => $requestLogs->firstItem(),
                'to' => $requestLogs->lastItem(),
            ]
        ]);
    }

    public function auditLogs(User $user)
    {
        $auditLogs = \App\Models\AuditLog::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'data' => $auditLogs->map(function ($log) {
                return [
                    'id' => $log->id,
                    'action' => $log->action,
                    'model_type' => class_basename($log->auditable_type),
                    'target' => class_basename($log->auditable_type) . ' #' . $log->auditable_id,
                    'time' => $log->created_at->diffForHumans(),
                ];
            }),
            'pagination' => [
                'current_page' => $auditLogs->currentPage(),
                'last_page' => $auditLogs->lastPage(),
                'per_page' => $auditLogs->perPage(),
                'total' => $auditLogs->total(),
                'from' => $auditLogs->firstItem(),
                'to' => $auditLogs->lastItem(),
            ]
        ]);
    }
}

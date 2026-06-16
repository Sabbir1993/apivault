<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\RequestController;

Route::get('/', function () {
    return redirect()->route('login');
});

// Public User Manual
Route::get('/manual', function () {
    return view('manual.index');
})->name('manual');

// Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store']);
    Route::get('register', [AuthController::class, 'registerView'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
});

Route::post('logout', [AuthController::class, 'destroy'])->name('logout')->middleware('auth');

// App Routes
use App\Http\Controllers\PasswordExpiryController;
use App\Http\Middleware\CheckPasswordExpiry;

// ... (existing imports)

// App Routes
// Documentation Routes
Route::get('/docs/{uuid}', [App\Http\Controllers\ApiDocumentationController::class, 'show'])->name('documentation.show');

Route::middleware(['auth', 'is_active'])->group(function () {
    // Password Expiry Routes
    Route::get('password/expired', [PasswordExpiryController::class, 'show'])->name('password.expired');
    Route::post('password/expired', [PasswordExpiryController::class, 'update'])->name('password.update_expired');
    Route::post('password/change', [PasswordExpiryController::class, 'update'])->name('password.change');

    Route::middleware([CheckPasswordExpiry::class])->group(function () {
        // Stats Route
        Route::get('/api/stats/top-requests', [\App\Http\Controllers\StatsController::class, 'getTopRequests'])->name('api.stats.top-requests');

        Route::get('/dashboard', [WorkspaceController::class, 'index'])->name('dashboard');

        // Workspace Routes
        Route::prefix('workspaces/{workspace}')->group(function () {
            // ... existing workspace routes
            
            // Documentation
            Route::get('/collections/{collection}/documentation', [App\Http\Controllers\ApiDocumentationController::class, 'index'])->name('documentation.index');
            Route::post('/collections/{collection}/documentation', [App\Http\Controllers\ApiDocumentationController::class, 'store'])->name('documentation.store');
            Route::put('/collections/{collection}/documentation/{uuid}', [App\Http\Controllers\ApiDocumentationController::class, 'update'])->name('documentation.update');
            Route::post('/collections/{collection}/documentation/{uuid}/duplicate', [App\Http\Controllers\ApiDocumentationController::class, 'duplicate'])->name('documentation.duplicate');
            Route::delete('/collections/{collection}/documentation/{uuid}', [App\Http\Controllers\ApiDocumentationController::class, 'destroy'])->name('documentation.destroy');

            // ... other routes

            Route::get('/', [WorkspaceController::class, 'show'])->name('workspaces.show');
            
            // Collection Runner
            Route::get('/collections/{collection}/runner', [\App\Http\Controllers\RunnerController::class, 'index'])->name('workspaces.runner');
            Route::get('/collections/{collection}/requests/{requestModel}/runner', [\App\Http\Controllers\RunnerController::class, 'indexRequest'])->name('workspaces.request.runner');

            // Request Runner UI (The main app view)
            Route::get('/requests/{request?}', [RequestController::class, 'show'])->name('requests.show');

            // Security Scan Results
            Route::prefix('security-scans')->name('security-scans.')->group(function () {
                Route::get('/', [\App\Http\Controllers\SecurityScanController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\SecurityScanController::class, 'store'])->name('store');
                Route::get('/stats', [\App\Http\Controllers\SecurityScanController::class, 'stats'])->name('stats');
                Route::get('/{securityScanResult}', [\App\Http\Controllers\SecurityScanController::class, 'show'])->name('show');
                Route::delete('/{securityScanResult}', [\App\Http\Controllers\SecurityScanController::class, 'destroy'])->name('destroy');
            });
        });

        // Full Check (UI Audit) - Moved to global scope to avoid workspace parameter error
        Route::prefix('full-checks')->name('full-checks.')->group(function () {
            Route::get('/', [\App\Http\Controllers\FullCheckController::class, 'index'])->name('index');
            Route::get('/{full_check_result}', [\App\Http\Controllers\FullCheckController::class, 'show'])->name('show');
            Route::delete('/{full_check_result}', [\App\Http\Controllers\FullCheckController::class, 'destroy'])->name('destroy');
        });

        // Admin Routes
        Route::middleware(['super_admin'])->prefix('admin')->name('admin.')->group(function () {
            // System Dashboard
            Route::prefix('dashboard')->name('dashboard.')->group(function () {
                Route::get('/', [\App\Http\Controllers\SystemDashboardController::class, 'index'])->name('index');
                Route::get('/collections', [\App\Http\Controllers\SystemDashboardController::class, 'collections'])->name('collections');
                Route::get('/usage', [\App\Http\Controllers\SystemDashboardController::class, 'usageMatrix'])->name('usage');
            });

            Route::get('/users', [\App\Http\Controllers\AdminUserController::class, 'index'])->name('users.index');
            Route::put('/users/{user}/approve', [\App\Http\Controllers\AdminUserController::class, 'approve'])->name('users.approve');
            Route::put('/users/{user}/role', [\App\Http\Controllers\AdminUserController::class, 'updateRole'])->name('users.updateRole');
            Route::put('/users/{user}/toggle-status', [\App\Http\Controllers\AdminUserController::class, 'toggleStatus'])->name('users.toggleStatus');
            Route::get('/users/{user}/activity', [\App\Http\Controllers\AdminUserController::class, 'activity'])->name('users.activity');
            Route::get('/users/{user}/request-logs', [\App\Http\Controllers\AdminUserController::class, 'requestLogs'])->name('users.requestLogs');
            Route::get('/users/{user}/audit-logs', [\App\Http\Controllers\AdminUserController::class, 'auditLogs'])->name('users.auditLogs');
            Route::put('/users/{user}/reset-password', [\App\Http\Controllers\AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        });
    });
});
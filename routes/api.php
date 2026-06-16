<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\WorkspaceApiController;
use App\Http\Controllers\Api\CollectionApiController;
use App\Http\Controllers\Api\RequestApiController;
use App\Http\Controllers\Api\ExecutionApiController;
use App\Http\Controllers\Api\ImportApiController;
use App\Http\Controllers\Api\CollectionImportExportController;

Route::name('api.')->middleware(['web', 'auth:sanctum'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::get('/users', [\App\Http\Controllers\Api\UserApiController::class, 'index']);

    // Workspaces
    Route::apiResource('workspaces', WorkspaceApiController::class);
    // Route::post('workspaces/{workspace}/import-collection', [ImportApiController::class, 'importCollection']);
    
    // Collections
    Route::apiResource('workspaces.collections', CollectionApiController::class);
    Route::post('collections/{collection}/folders', [CollectionApiController::class, 'storeFolder']);
    Route::apiResource('collections.permissions', \App\Http\Controllers\Api\CollectionPermissionController::class)->only(['index', 'store', 'destroy']);
    
    // Requests
    Route::apiResource('collections.requests', RequestApiController::class)->parameters([
        'requests' => 'requestModel'
    ]);
    Route::post('collections/{collection}/requests/{requestModel}/duplicate', [RequestApiController::class, 'duplicate']);
    Route::post('collections/{collection}/requests/{requestModel}/responses', [RequestApiController::class, 'saveResponse']);
    Route::delete('collections/{collection}/requests/{requestModel}/responses/{responseId}', [RequestApiController::class, 'deleteResponse']);
    
    // Execution
    // Execution
    Route::post('/execute/{requestModel}', [ExecutionApiController::class, 'execute']);
    Route::post('/logs/store', [ExecutionApiController::class, 'storeLog']);

    // Environments & Variables
    Route::apiResource('environments', \App\Http\Controllers\Api\EnvironmentApiController::class);
    Route::post('environments/{environment}/certificates', [\App\Http\Controllers\Api\EnvironmentApiController::class, 'uploadCertificates']);
    Route::apiResource('variables', \App\Http\Controllers\Api\VariableApiController::class);

    // Runner
    Route::get('collections/{collection}/runs', [\App\Http\Controllers\Api\RunnerApiController::class, 'index']);
    Route::post('collections/{collection}/runs', [\App\Http\Controllers\Api\RunnerApiController::class, 'store']);
    Route::get('collections/{collection}/runs/{run}', [\App\Http\Controllers\Api\RunnerApiController::class, 'show']);
    Route::get('collections/{collection}/runner-data', [\App\Http\Controllers\Api\RunnerApiController::class, 'runnerData']);
    Route::get('collections/{collection}/requests/{requestModel}/runner-data', [\App\Http\Controllers\Api\RunnerApiController::class, 'runnerDataForRequest']);
    Route::post('/runs/report', [\App\Http\Controllers\Api\RunnerApiController::class, 'storeReport']);

    // Import/Export (Legacy/Other)
    Route::post('workspaces/{workspace}/import', [CollectionImportExportController::class, 'import']);
    Route::post('workspaces/{workspace}/import/chunk', [CollectionImportExportController::class, 'importChunk']);
    Route::get('collections/{collection}/export', [CollectionImportExportController::class, 'export']);
    
    // History
    Route::get('history', [\App\Http\Controllers\Api\HistoryApiController::class, 'index']);
    Route::get('history/{id}', [\App\Http\Controllers\Api\HistoryApiController::class, 'show']);
    Route::delete('history/clear', [\App\Http\Controllers\Api\HistoryApiController::class, 'clear']);
    
    // Mock Servers
    Route::apiResource('workspaces.mock-servers', \App\Http\Controllers\Api\MockServerApiController::class)->parameters([
        'mock-servers' => 'mockServer'
    ]);
    Route::apiResource('mock-servers.permissions', \App\Http\Controllers\Api\MockServerPermissionController::class)->only(['index', 'store', 'destroy'])->parameters([
        'mock-servers' => 'mockServer'
    ]);
    Route::apiResource('mock-servers.endpoints', \App\Http\Controllers\Api\MockEndpointApiController::class)->parameters([
        'mock-servers' => 'mockServer',
        'endpoints' => 'mockEndpoint'
    ]);
    Route::apiResource('mock-servers.endpoints.responses', \App\Http\Controllers\Api\MockResponseApiController::class)->parameters([
        'mock-servers' => 'mockServer',
        'endpoints' => 'mockEndpoint',
        'responses' => 'mockResponse'
    ]);

    // Flows
    Route::apiResource('workspaces.flows', \App\Http\Controllers\Api\FlowApiController::class)->parameters([
        'flows' => 'flow'
    ]);
    Route::post('flows/{flow}/logs', [\App\Http\Controllers\Api\FlowApiController::class, 'storeLog']);

    // Comments
    Route::apiResource('workspaces.requests.comments', \App\Http\Controllers\Api\CommentApiController::class)->only(['index', 'store', 'destroy'])->parameters([
        'requests' => 'apiRequest'
    ]);

    // Notifications
    Route::get('notifications', [\App\Http\Controllers\Api\NotificationApiController::class, 'index']);
    Route::post('notifications/mark-read', [\App\Http\Controllers\Api\NotificationApiController::class, 'markRead']);
    Route::delete('notifications', [\App\Http\Controllers\Api\NotificationApiController::class, 'destroyAll']);
    Route::post('user/preferences', [\App\Http\Controllers\Api\NotificationApiController::class, 'updatePreferences']);

    // Monitors
    Route::get('monitors', [\App\Http\Controllers\Api\MonitorApiController::class, 'index']);
    Route::post('monitors', [\App\Http\Controllers\Api\MonitorApiController::class, 'store']);
    Route::get('monitors/dashboard/stats', [\App\Http\Controllers\Api\MonitorApiController::class, 'dashboard']); // slightly changed dashboard route so it doesn't conflict with {monitor}
    Route::put('monitors/{monitor}', [\App\Http\Controllers\Api\MonitorApiController::class, 'update']);
    Route::delete('monitors/{monitor}', [\App\Http\Controllers\Api\MonitorApiController::class, 'destroy']);
    Route::get('monitors/{monitor}/checks', [\App\Http\Controllers\Api\MonitorApiController::class, 'checks']);
    Route::post('monitors/{monitor}/run', [\App\Http\Controllers\Api\MonitorApiController::class, 'runNow']);

    // Full Checks
    Route::post('full-checks', [\App\Http\Controllers\FullCheckController::class, 'store']);
});

// Public Mock Server Execution Routes (no authentication required)
Route::prefix('mock')->name('mock.')->group(function () {
    Route::any('{serverUuid}/{path?}', [\App\Http\Controllers\MockExecutionController::class, 'handleRequest'])
        ->where('path', '.*'); // Allow any path including slashes
});

// Telemetry Ping Route (Receiver)
Route::post('/telemetry/ping', [\App\Http\Controllers\TelemetryController::class, 'ping'])->name('telemetry.ping');

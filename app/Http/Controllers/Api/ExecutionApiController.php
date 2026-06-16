<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Request as RequestModel;
use App\Services\RequestExecutionService;
use Illuminate\Http\Request;

class ExecutionApiController extends Controller
{
    protected RequestExecutionService $executionService;

    public function __construct(RequestExecutionService $executionService)
    {
        $this->executionService = $executionService;
    }

    public function execute(Request $request, RequestModel $requestModel)
    {
        $data = $request->all();

        // If multipart, some fields might be JSON strings
        if ($request->isMethod('post') && $request->header('Content-Type') && str_contains($request->header('Content-Type'), 'multipart/form-data')) {
            if (isset($data['params']) && is_string($data['params'])) {
                $data['params'] = json_decode($data['params'], true);
            }
            if (isset($data['headers']) && is_string($data['headers'])) {
                $data['headers'] = json_decode($data['headers'], true);
            }
        }

        // 1. Save any pending changes to the request first
        // 1. Update the model IN MEMORY only (do not save to DB)
        // User requested: "don't parse anything on server enven remove reqeustModel update activity"
        // We trust the passed values are already parsed by the client.
        
        $requestModel->forceFill([
            'name' => $data['name'] ?? $requestModel->name,
            'method' => $data['method'] ?? $requestModel->method,
            'url' => $data['url'] ?? $requestModel->url,
            'description' => $data['description'] ?? $requestModel->description,
            'headers' => $data['headers'] ?? $requestModel->headers,
            'params' => $data['params'] ?? $requestModel->params,
            'path_variables' => $data['path_variables'] ?? $requestModel->path_variables,
            'body_type' => $data['body_type'] ?? $requestModel->body_type,
            'body' => $data['body'] ?? $requestModel->body,
            'auth_type' => $data['auth_type'] ?? $requestModel->auth_type,
            'auth_data' => $data['auth_data'] ?? $requestModel->auth_data,
        ]);
        
        $requestModel->load('collection');

        // 2. Execute
        $environment = null;
        if ($request->has('environment_id')) {
            $environment = \App\Models\Environment::where('id', $request->input('environment_id'))
                ->where('user_id', $request->user()->id)
                ->first();
        }

        // 3. Handle Files
        $files = $request->file('body_files', []);

        $logOnly = filter_var($request->input('log_only', false), FILTER_VALIDATE_BOOLEAN);

        $log = $this->executionService->execute($requestModel, $environment, $request->user()->id, $files, $logOnly);

        return response()->json($log);
    }

    public function storeLog(Request $request) 
    {
        $validated = $request->validate([
            'id' => 'required|exists:requests,id',
            // 'workspace_id' => 'required|exists:workspaces,id', // Resolved from request ID
            'method' => 'required|string',
            'url' => 'required|string',
            'headers' => 'nullable|array',
            'body' => 'nullable', 
            'status_code' => 'nullable|integer',
            'duration_ms' => 'nullable|numeric',
            'size_bytes' => 'nullable|numeric',
            'response_headers' => 'nullable|array',
            'response_body' => 'nullable',
            'error_message' => 'nullable|string'
        ]);

        $reqModel = RequestModel::findOrFail($validated['id']);
        
        $log = \App\Models\RequestLog::create([
            'request_id' => $validated['id'],
            'user_id' => $request->user()->id,
            'workspace_id' => $reqModel->collection->workspace_id,
            'method' => $validated['method'],
            'url' => $validated['url'],
            'status_code' => $validated['status_code'] ?? 0,
            'duration_ms' => $validated['duration_ms'] ?? 0,
            'size_bytes' => $validated['size_bytes'] ?? 0,
            'request_headers' => $validated['headers'] ?? [],
            'request_body' => is_array($validated['body'] ?? null) ? json_encode($validated['body']) : ($validated['body'] ?? null),
            'response_headers' => $validated['response_headers'] ?? [],
            'response_body' => $validated['response_body'] ?? '',
            'error_message' => $validated['error_message'] ?? null
        ]);

        return response()->json($log, 201);
    }
}

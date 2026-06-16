<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MockEndpoint;
use App\Models\MockResponse;
use App\Models\MockServer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MockResponseApiController extends Controller
{
    public function index(Request $request, MockServer $mockServer, MockEndpoint $mockEndpoint)
    {
        $user = auth()->user();
        
        if ($mockEndpoint->mock_server_id !== $mockServer->id) {
            abort(404);
        }
        
        if (!$mockServer->canAccess($user)) {
            abort(403, 'You do not have access to this endpoint.');
        }
        
        return response()->json($mockEndpoint->responses()->orderBy('order')->get());
    }

    public function store(Request $request, MockServer $mockServer, MockEndpoint $mockEndpoint)
    {
        $user = auth()->user();
        
        if ($mockEndpoint->mock_server_id !== $mockServer->id) {
            abort(404);
        }
        
        if (!$mockServer->canEdit($user)) {
            abort(403, 'You do not have permission to create responses on this endpoint.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'status_code' => 'required|integer|min:100|max:599',
            'headers' => 'nullable|array',
            'body' => 'nullable|string',
            'is_default' => 'boolean',
            'conditions' => 'nullable|array', // Structure: [{target: 'query', key: 'id', operator: '=', value: '1'}]
            'order' => 'integer',
            'delay' => 'nullable|integer|min:0|max:60000' // Delay in milliseconds, max 60 seconds
        ]);

        if (!empty($validated['is_default']) && $validated['is_default']) {
            // Unset other defaults
            $mockEndpoint->responses()->update(['is_default' => false]);
        }

        $response = $mockEndpoint->responses()->create($validated);

        return response()->json($response, 201);
    }

    public function show(MockServer $mockServer, MockEndpoint $mockEndpoint, MockResponse $mockResponse)
    {
        $user = auth()->user();
        
        if ($mockResponse->mock_endpoint_id !== $mockEndpoint->id || $mockEndpoint->mock_server_id !== $mockServer->id) {
            abort(404);
        }
        
        if (!$mockServer->canAccess($user)) {
            abort(403, 'You do not have access to this response.');
        }
        
        return response()->json($mockResponse);
    }

    public function update(Request $request, MockServer $mockServer, MockEndpoint $mockEndpoint, MockResponse $mockResponse)
    {
        $user = auth()->user();
        
        if ($mockResponse->mock_endpoint_id !== $mockEndpoint->id || $mockEndpoint->mock_server_id !== $mockServer->id) {
            abort(404);
        }
        
        if (!$mockServer->canEdit($user)) {
            abort(403, 'You do not have permission to edit this response.');
        }

        $validated = $request->validate([
            'name' => 'string|max:255',
            'status_code' => 'integer|min:100|max:599',
            'headers' => 'nullable|array',
            'body' => 'nullable|string',
            'is_default' => 'boolean',
            'conditions' => 'nullable|array',
            'order' => 'integer',
            'delay' => 'nullable|integer|min:0|max:60000'
        ]);

        if (!empty($validated['is_default']) && $validated['is_default']) {
            $mockEndpoint->responses()->where('id', '!=', $mockResponse->id)->update(['is_default' => false]);
        }

        $mockResponse->update($validated);

        return response()->json($mockResponse);
    }

    public function destroy(MockServer $mockServer, MockEndpoint $mockEndpoint, MockResponse $mockResponse)
    {
        $user = auth()->user();
        
        if ($mockResponse->mock_endpoint_id !== $mockEndpoint->id || $mockEndpoint->mock_server_id !== $mockServer->id) {
            abort(404);
        }
        
        if (!$mockServer->canEdit($user)) {
            abort(403, 'You do not have permission to delete this response.');
        }

        $mockResponse->delete();

        return response()->json(['message' => 'Response deleted']);
    }
}

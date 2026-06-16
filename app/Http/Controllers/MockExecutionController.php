<?php

namespace App\Http\Controllers;

use App\Models\MockEndpoint;
use App\Models\MockServer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MockExecutionController extends Controller
{
    /**
     * Handle public mock server requests
     * This endpoint is public and doesn't require authentication
     */
    public function handleRequest(Request $request, $serverUuid, $path = null)
    {
        // 1. Find the Mock Server
        $server = MockServer::where('uuid', $serverUuid)->firstOrFail();

        // 2. Check if server is public or if user has access
        $user = auth()->user();
        if (!$server->canAccess($user)) {
            return response()->json(['error' => 'Mock server not found or access denied'], 404);
        }

        // 3. Resolve the path
        $requestMethod = $request->method();
        
        // Get path from route parameter or extract from request URI
        if ($path !== null && $path !== '') {
            $requestPath = '/' . ltrim($path, '/');
        } else {
            // Extract path from request URI if route parameter is empty
            $requestUri = $request->getRequestUri();
            $basePath = '/api/mock/' . $serverUuid;
            if (strpos($requestUri, $basePath) === 0) {
                $remaining = substr($requestUri, strlen($basePath));
                // Remove query string
                if (($pos = strpos($remaining, '?')) !== false) {
                    $remaining = substr($remaining, 0, $pos);
                }
                $requestPath = $remaining ?: '/';
            } else {
                $requestPath = '/';
            }
        }
        
        // Ensure path starts with /
        if (substr($requestPath, 0, 1) !== '/') {
            $requestPath = '/' . $requestPath;
        }
        
        // Handle query string in path if present (shouldn't happen after above, but just in case)
        if (strpos($requestPath, '?') !== false) {
            $requestPath = strstr($requestPath, '?', true);
        }

        // 4. Find matching endpoint
        $endpoints = $server->endpoints()->where('method', $requestMethod)->get();
        $matchedEndpoint = null;
        $pathVars = [];

        // First, try exact match
        foreach ($endpoints as $endpoint) {
            if ($endpoint->path === $requestPath) {
                $matchedEndpoint = $endpoint;
                break;
            }
        }

        // If no exact match, try pattern matching
        if (!$matchedEndpoint) {
            foreach ($endpoints as $endpoint) {
                // Skip if endpoint path has no variables and didn't match exactly
                if (strpos($endpoint->path, '{') === false) {
                    continue;
                }
                
                // Convert path pattern to regex: /users/{id} -> ^/users/([^/]+)$
                $pattern = preg_replace('/\{[^\}]+\}/', '([^/]+)', preg_quote($endpoint->path, '#'));
                $pattern = '#^' . $pattern . '$#';
                
                if (preg_match($pattern, $requestPath, $matches)) {
                    $matchedEndpoint = $endpoint;
                    // Extract path variables
                    preg_match_all('/\{([^\}]+)\}/', $endpoint->path, $varNames);
                    if (!empty($varNames[1])) {
                        foreach ($varNames[1] as $index => $varName) {
                            $pathVars[$varName] = $matches[$index + 1] ?? null;
                        }
                    }
                    break;
                }
            }
        }

        if (!$matchedEndpoint) {
            return response()->json([
                'error' => 'Mock endpoint not found',
                'message' => "No endpoint found for {$requestMethod} {$requestPath}"
            ], 404);
        }

        // 5. Find matching response based on conditions
        $responses = $matchedEndpoint->responses()->orderBy('order')->get();
        $selectedResponse = null;
        $conditionalResponses = [];
        $defaultResponse = null;
        $unconditionalResponses = [];

        // Categorize responses
        foreach ($responses as $response) {
            $hasConditions = !empty($response->conditions) && is_array($response->conditions) && count($response->conditions) > 0;
            
            if ($hasConditions) {
                $conditionalResponses[] = $response;
                // Check if conditions match
                if ($this->checkConditions($request, $response->conditions, $pathVars)) {
                    $selectedResponse = $response;
                    break; // Found matching conditional response
                }
            } else {
                // Response without conditions
                if ($response->is_default) {
                    $defaultResponse = $response;
                } else {
                    $unconditionalResponses[] = $response;
                }
            }
        }

        // If no conditional response matched, use default
        if (!$selectedResponse && $defaultResponse) {
            $selectedResponse = $defaultResponse;
        }

        // If we have conditional responses but none matched and no default, return "no data found"
        if (!$selectedResponse && !empty($conditionalResponses)) {
            return response()->json([
                'error' => 'No data found',
                'message' => 'No response matches the request conditions'
            ], 404);
        }

        // Fallback to first unconditional response only if no conditional responses exist
        if (!$selectedResponse && !empty($unconditionalResponses) && empty($conditionalResponses)) {
            $selectedResponse = $unconditionalResponses[0];
        }

        if (!$selectedResponse) {
            return response()->json(['error' => 'No response defined for this endpoint'], 500);
        }

        // 6. Process response with variable substitution
        $responseContent = $this->substituteVariables(
            $selectedResponse->body,
            $request,
            $pathVars,
            $server
        );
        
        $status = $selectedResponse->status_code;
        $headers = $this->substituteVariablesInHeaders(
            $selectedResponse->headers ?? [],
            $request,
            $pathVars,
            $server
        );

        // 7. Apply delay if configured (for simulating network latency)
        $delay = $selectedResponse->delay ?? 0;
        if ($delay > 0) {
            usleep($delay * 1000); // Convert ms to microseconds
        }

        // 8. Return the response
        return response($responseContent, $status)->withHeaders($headers);
    }

    private function checkConditions(Request $request, $conditions, $pathVars = [])
    {
        if (empty($conditions)) {
            // If no conditions are defined, this response is not a candidate
            // (unless it's the default, which is handled by fallback logic)
            return false; 
        }

        foreach ($conditions as $condition) {
            // [{target: 'query', key: 'id', operator: '=', value: '1'}, {target: 'path', key: 'id', operator: '=', value: '123'}]
            $target = $condition['target'] ?? '';
            $key = $condition['key'] ?? '';
            $operator = $condition['operator'] ?? '=';
            $expectedValue = $condition['value'] ?? '';

            $actualValue = null;

            switch ($target) {
                case 'query':
                    $actualValue = $request->query($key);
                    break;
                case 'header':
                    $actualValue = $request->header($key);
                    break;
                case 'body':
                    $actualValue = $request->input($key); // Works for JSON/Form
                    break;
                case 'path':
                    $actualValue = $pathVars[$key] ?? null;
                    break;
                case 'cookie':
                    $actualValue = $request->cookie($key);
                    break;
            }

            if (!$this->evaluateCondition($actualValue, $operator, $expectedValue)) {
                return false;
            }
        }

        return true;
    }

    private function evaluateCondition($actual, $operator, $expected)
    {
        switch ($operator) {
            case '=':
            case '==':
                return $actual == $expected;
            case '!=':
                return $actual != $expected;
            case '>':
                return $actual > $expected;
            case '>=':
                return $actual >= $expected;
            case '<':
                return $actual < $expected;
            case '<=':
                return $actual <= $expected;
            case 'contains':
                return str_contains((string)$actual, (string)$expected);
            case '!contains':
                return !str_contains((string)$actual, (string)$expected);
            case 'empty':
                return empty($actual);
            case '!empty':
                return !empty($actual);
            case 'regex':
                return preg_match($expected, (string)$actual);
            default:
                return false;
        }
    }

    /**
     * Substitute variables in response body
     * Supports: {{request.query.id}}, {{request.path.id}}, {{request.header.Authorization}}, {{request.body.email}}
     */
    private function substituteVariables($content, Request $request, $pathVars = [], $server = null)
    {
        if (empty($content)) {
            return $content;
        }

        return preg_replace_callback('/\{\{([^}]+)\}\}/', function ($matches) use ($request, $pathVars, $server) {
            $var = trim($matches[1]);
            $parts = explode('.', $var);
            
            if (count($parts) < 2) {
                return $matches[0];
            }

            $source = $parts[0];
            $type = $parts[1];
            $key = $parts[2] ?? null;

            switch ($source) {
                case 'request':
                    switch ($type) {
                        case 'query':
                            return $request->query($key) ?? '';
                        case 'path':
                            return $pathVars[$key] ?? '';
                        case 'header':
                            return $request->header($key) ?? '';
                        case 'body':
                            return $request->input($key) ?? '';
                        case 'cookie':
                            return $request->cookie($key) ?? '';
                        case 'method':
                            return $request->method();
                        case 'url':
                            return $request->fullUrl();
                    }
                    break;
                case 'random':
                    switch ($type) {
                        case 'int':
                            $min = isset($parts[2]) ? (int)$parts[2] : 0;
                            $max = isset($parts[3]) ? (int)$parts[3] : 100;
                            return rand($min, $max);
                        case 'string':
                            $length = isset($parts[2]) ? (int)$parts[2] : 10;
                            return substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, $length);
                        case 'uuid':
                            return (string)\Illuminate\Support\Str::uuid();
                        case 'timestamp':
                            return time();
                    }
                    break;
                case 'server':
                    if ($server && $type === 'uuid') {
                        return $server->uuid;
                    }
                    break;
            }

            return $matches[0];
        }, $content);
    }

    /**
     * Substitute variables in response headers
     */
    private function substituteVariablesInHeaders($headers, Request $request, $pathVars = [], $server = null)
    {
        if (empty($headers)) {
            return [];
        }

        $processed = [];
        foreach ($headers as $key => $value) {
            $processed[$key] = $this->substituteVariables($value, $request, $pathVars, $server);
        }

        return $processed;
    }
}

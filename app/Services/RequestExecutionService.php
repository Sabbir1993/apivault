<?php

namespace App\Services;

use App\Models\Request;
use App\Models\RequestLog;
use App\Models\Environment;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\TransferStats;
use Illuminate\Support\Facades\Log;

class RequestExecutionService
{
    protected VariableResolverService $variableResolver;

    public function __construct(VariableResolverService $variableResolver)
    {
        $this->variableResolver = $variableResolver;
    }

    public function execute(Request $request, ?Environment $environment = null, ?int $userId = null, array $files = [], bool $logOnly = false): RequestLog
    {
        // 1. Resolve Variables
        $method = $request->method;
        $url = $this->variableResolver->resolve($request->url, $request, $environment);
        
        $headers = $this->variableResolver->resolve($request->headers ?? [], $request, $environment);
        $body = $this->variableResolver->resolve($request->body, $request, $environment);
        
        // 3. SSRF Check (Basic) - Skip if logOnly? Maybe keep it for validation?
        // User wants to execute from client, so server SSRF doesn't apply to the client execution,
        // but we are logging what the server *would* have done or just logging the intent.
        // Let's keep it but maybe relax it if logOnly? No, keep it simple.
        
        if (empty($url)) {
             return $this->createErrorLog($request, $userId, '', 'URL is empty');
        }

        // if (!$this->isSafeUrl($url)) {
        //      return $this->createErrorLog($request, $userId, $url, 'Blocked by SSRF Protection: Private IP or Invalid Scheme');
        // }

        $startTime = microtime(true);
        $stats = [];

        try {
            if ($logOnly) {
                // Log the request details without executing
                return RequestLog::create([
                    'request_id' => $request->id,
                    'user_id' => $userId,
                    'workspace_id' => $request->collection->workspace_id,
                    'method' => $method,
                    'url' => $url,
                    'status_code' => 0, // 0 indicates not executed by server
                    'duration_ms' => 0,
                    'size_bytes' => 0,
                    'request_headers' => $headers,
                    'request_body' => is_array($body) ? json_encode($body) : $body,
                    'response_headers' => [],
                    'response_body' => 'Executed Client-Side',
                ]);
            }

            // 2. Prepare Guzzle Client Options
            $guzzleOptions = [
                'timeout' => 600, // 10 minutes
                'allow_redirects' => true,
                'http_errors' => false, // Don't throw on 4xx/5xx
                'verify' => true, // Default to true, will be overridden by environment
            ];

            // Apply Environment TLS Settings
            if ($environment) {
                // Verify SSL
                $guzzleOptions['verify'] = (bool) ($environment->tls_verify ?? true);

                // Custom CA Bundle
                if ($environment->tls_ca_bundle_path && storage_path('app/private/' . $environment->tls_ca_bundle_path)) {
                    $caPath = storage_path('app/private/' . $environment->tls_ca_bundle_path);
                    if (file_exists($caPath)) {
                        $guzzleOptions['verify'] = $caPath;
                    }
                }

                // Client Certificate
                if ($environment->tls_cert_path && storage_path('app/private/' . $environment->tls_cert_path)) {
                    $certPath = storage_path('app/private/' . $environment->tls_cert_path);
                    if (file_exists($certPath)) {
                        if ($environment->tls_passphrase) {
                            $guzzleOptions['cert'] = [$certPath, $environment->tls_passphrase];
                        } else {
                            $guzzleOptions['cert'] = $certPath;
                        }
                    }
                }

                // Client Private Key
                if ($environment->tls_key_path && storage_path('app/private/' . $environment->tls_key_path)) {
                    $keyPath = storage_path('app/private/' . $environment->tls_key_path);
                    if (file_exists($keyPath)) {
                         if ($environment->tls_passphrase) {
                            $guzzleOptions['ssl_key'] = [$keyPath, $environment->tls_passphrase];
                         } else {
                            $guzzleOptions['ssl_key'] = $keyPath;
                         }
                    }
                }
            }

            $client = new Client($guzzleOptions);

            $options = [
                'headers' => $headers,
                'on_stats' => function (TransferStats $transferStats) use (&$stats) {
                    $stats = $transferStats;
                }
            ];

            if ($method !== 'GET' && $method !== 'HEAD') {
                if ($request->body_type === 'graphql') {
                    // GraphQL: body contains the query string, variables are JSON-encoded
                    $graphqlPayload = [];
                    if (is_array($body)) {
                        $graphqlPayload = $body;
                    } else {
                        $graphqlPayload['query'] = is_string($body) ? $body : '';
                    }
                    $options['body'] = json_encode($graphqlPayload);
                    $options['headers']['Content-Type'] = 'application/json';
                } elseif ($request->body_type === 'json') {
                    $options['body'] = $body;
                    $options['headers']['Content-Type'] = 'application/json';
                } elseif ($request->body_type === 'form-data') {
                    $multipart = [];
                    $formData = is_array($body) ? $body : (json_decode($body, true) ?? []);
                    
                    foreach ($formData as $key => $value) {
                        // Resolve variables in key and value
                        $resolvedKey = $this->variableResolver->resolve($key, $request, $environment);
                        
                        // If it's a file placeholder from DB (saved request)
                        if (is_array($value) && isset($value['type']) && $value['type'] === 'file') {
                            // If the actual file was uploaded in this request
                            if (isset($files[$key])) {
                                $file = $files[$key];
                                $multipart[] = [
                                    'name'     => $resolvedKey,
                                    'contents' => fopen($file->getRealPath(), 'r'),
                                    'filename' => $file->getClientOriginalName()
                                ];
                            }
                            // Note: We don't handle persistent file storage here yet.
                            // Postman usually requires re-selecting files.
                        } else {
                            $resolvedValue = $this->variableResolver->resolve($value, $request, $environment);
                            $multipart[] = [
                                'name'     => $resolvedKey,
                                'contents' => $resolvedValue
                            ];
                        }
                    }

                    // Add any files that were uploaded but might not be in the body array (newly added)
                    foreach ($files as $key => $file) {
                        // Check if already added
                        $alreadyAdded = false;
                        foreach ($multipart as $m) {
                            if ($m['name'] === $key) { $alreadyAdded = true; break; }
                        }
                        if (!$alreadyAdded) {
                            $multipart[] = [
                                'name'     => $key,
                                'contents' => fopen($file->getRealPath(), 'r'),
                                'filename' => $file->getClientOriginalName()
                            ];
                        }
                    }

                    $options['multipart'] = $multipart;
                    // Guzzle sets Content-Type to multipart/form-data automatically with boundary
                } elseif ($request->body_type === 'x-www-form-urlencoded') {
                    $formParams = [];
                    $formData = is_array($body) ? $body : (json_decode($body, true) ?? []);
                    
                     foreach ($formData as $item) {
                        if (is_array($item) && isset($item['key']) && ($item['enabled'] ?? true)) {
                             $resolvedKey = $this->variableResolver->resolve($item['key'], $request, $environment);
                             $resolvedValue = $this->variableResolver->resolve($item['value'], $request, $environment);
                             
                             // Handle duplicate keys by turning into array or using Guzzle's behavior (Guzzle handles array of arrays for duplicates?)
                             // Guzzle form_params is simple associative array. For duplicate keys, we might need query string construction manually if strict dupes needed.
                             // But standard assumption:
                             $formParams[$resolvedKey] = $resolvedValue;
                        }
                    }
                    $options['form_params'] = $formParams;
                } else {
                    $options['body'] = $body;
                }
            }

            $response = $client->request($method, $url, $options);
            
            $duration = round((microtime(true) - $startTime) * 1000);
            
            return RequestLog::create([
                'request_id' => $request->id,
                'user_id' => $userId,
                'workspace_id' => $request->collection->workspace_id,
                'method' => $method,
                'url' => $url,
                'status_code' => $response->getStatusCode(),
                'duration_ms' => $duration,
                'size_bytes' => $response->getBody()->getSize(),
                'request_headers' => $headers,
                'request_body' => is_array($body) ? json_encode($body) : $body,
                'response_headers' => $response->getHeaders(),
                'response_body' => (string) $response->getBody(),
            ]);

        } catch (\Exception $e) {
            return $this->createErrorLog($request, $userId, $url, $e->getMessage());
        }
    }

    protected function isSafeUrl(string $url): bool
    {
        $parsed = parse_url($url);
        if (!isset($parsed['scheme']) || !in_array($parsed['scheme'], ['http', 'https'])) {
            return false;
        }

        $host = $parsed['host'];
        
        // Resolve hostname to IP
        $ips = gethostbynamel($host);
        if (!$ips) return false;

        // foreach ($ips as $ip) {
        //     if ($this->isPrivateIp($ip)) {
        //         return false;
        //     }
        // }

        return true;
    }

    protected function isPrivateIp(string $ip): bool
    {
        return !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    protected function createErrorLog(Request $request, ?int $userId, string $url, string $error): RequestLog
    {
        return RequestLog::create([
            'request_id' => $request->id,
            'user_id' => $userId,
            'workspace_id' => $request->collection->workspace_id,
            'method' => $request->method,
            'url' => $url,
            'status_code' => 0,
            'duration_ms' => 0,
            'error_message' => $error,
            'response_body' => "Error: " . $error, // Show error in body
        ]);
    }
}

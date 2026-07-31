<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\MonitorAlert;
use Carbon\Carbon;

class MonitorApiController extends Controller
{
    /**
     * List all monitors for a workspace with latest check & stats.
     */
    public function index(Request $request)
    {
        $monitors = Monitor::where('user_id', $request->user()->id)
            ->with('latestCheck')
            ->withCount('checks')
            ->get()
            ->map(function ($monitor) {
                // Calculate uptime for last 24h
                $last24h = $monitor->checks()
                    ->where('checked_at', '>=', now()->subDay())
                    ->get();

                $total = $last24h->count();
                $successful = $last24h->where('is_success', true)->count();
                $uptime = $total > 0 ? round(($successful / $total) * 100, 2) : 100;
                $avgLatency = $total > 0 ? round($last24h->avg('response_time_ms'), 0) : 0;

                $monitor->uptime_24h = $uptime;
                $monitor->avg_latency_24h = $avgLatency;
                $monitor->total_checks = $total;

                return $monitor;
            });

        return response()->json($monitors);
    }

    /**
     * Create a new monitor.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url' => [
                'required', 'url', 'max:2048',
                function ($attribute, $value, $fail) {
                    $host = strtolower(parse_url($value, PHP_URL_HOST) ?? '');
                    $blocked = ['localhost', '127.0.0.1', '::1', '0.0.0.0', '[::1]'];
                    if (in_array($host, $blocked) || str_ends_with($host, '.local') || str_ends_with($host, '.localhost')) {
                        $fail('Localhost and local addresses are not allowed. Please use a valid public domain.');
                    }
                },
            ],
            'method' => 'required|in:GET,POST,PUT,DELETE,PATCH,HEAD',
            'headers' => 'nullable|array',
            'body' => 'nullable|string',
            'expected_status' => 'required|integer|min:100|max:599',
            'interval_minutes' => 'required|in:1,5,15,60',
            'is_active' => 'boolean',
            'alert_email' => 'nullable|email|max:255',
            'alert_webhook' => 'nullable|url|max:2048',
            'alert_slack' => 'nullable|url|max:2048',
        ]);

        $monitor = Monitor::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return response()->json($monitor, 201);
    }

    /**
     * Update a monitor.
     */
    public function update(Request $request, Monitor $monitor)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'url' => [
                'sometimes', 'url', 'max:2048',
                function ($attribute, $value, $fail) {
                    $host = strtolower(parse_url($value, PHP_URL_HOST) ?? '');
                    $blocked = ['localhost', '127.0.0.1', '::1', '0.0.0.0', '[::1]'];
                    if (in_array($host, $blocked) || str_ends_with($host, '.local') || str_ends_with($host, '.localhost')) {
                        $fail('Localhost and local addresses are not allowed. Please use a valid public domain.');
                    }
                },
            ],
            'method' => 'sometimes|in:GET,POST,PUT,DELETE,PATCH,HEAD',
            'headers' => 'nullable|array',
            'body' => 'nullable|string',
            'expected_status' => 'sometimes|integer|min:100|max:599',
            'interval_minutes' => 'sometimes|in:1,5,15,60',
            'is_active' => 'boolean',
            'alert_email' => 'nullable|email|max:255',
            'alert_webhook' => 'nullable|url|max:2048',
            'alert_slack' => 'nullable|url|max:2048',
        ]);

        $monitor->update($validated);

        return response()->json($monitor->fresh('latestCheck'));
    }

    /**
     * Delete a monitor.
     */
    public function destroy(Monitor $monitor)
    {
        $monitor->delete();
        return response()->json(['message' => 'Monitor deleted'], 200);
    }

    /**
     * Get check history for a monitor (for charts).
     */
    public function checks(Monitor $monitor, Request $request)
    {
        $hours = $request->input('hours', 24);

        $checks = $monitor->checks()
            ->where('checked_at', '>=', now()->subHours($hours))
            ->orderBy('checked_at', 'asc')
            ->get();

        // Calculate stats
        $total = $checks->count();
        $successful = $checks->where('is_success', true)->count();
        $failed = $total - $successful;
        $uptime = $total > 0 ? round(($successful / $total) * 100, 2) : 100;
        $avgLatency = $total > 0 ? round($checks->avg('response_time_ms'), 0) : 0;
        $maxLatency = $total > 0 ? round($checks->max('response_time_ms'), 0) : 0;
        $minLatency = $total > 0 ? round($checks->min('response_time_ms'), 0) : 0;

        return response()->json([
            'checks' => $checks,
            'stats' => [
                'total' => $total,
                'successful' => $successful,
                'failed' => $failed,
                'uptime' => $uptime,
                'avg_latency' => $avgLatency,
                'max_latency' => $maxLatency,
                'min_latency' => $minLatency,
            ],
        ]);
    }

    /**
     * Execute an immediate health check.
     */
    public function runNow(Monitor $monitor)
    {
        $check = $this->executeCheck($monitor);

        return response()->json([
            'check' => $check,
            'monitor' => $monitor->fresh('latestCheck'),
        ]);
    }

    /**
     * Dashboard aggregated stats for workspace.
     */
    public function dashboard(Request $request)
    {
        $monitors = Monitor::where('user_id', $request->user()->id)->get();

        $totalMonitors = $monitors->count();
        $activeMonitors = $monitors->where('is_active', true)->count();

        // Overall uptime (last 24h)
        $allChecks = MonitorCheck::whereIn('monitor_id', $monitors->pluck('id'))
            ->where('checked_at', '>=', now()->subDay())
            ->get();

        $totalChecks = $allChecks->count();
        $successfulChecks = $allChecks->where('is_success', true)->count();
        $overallUptime = $totalChecks > 0 ? round(($successfulChecks / $totalChecks) * 100, 2) : 100;
        $avgLatency = $totalChecks > 0 ? round($allChecks->avg('response_time_ms'), 0) : 0;

        // Incidents (failures in last 24h)
        $incidents = $allChecks->where('is_success', false)->count();

        return response()->json([
            'total_monitors' => $totalMonitors,
            'active_monitors' => $activeMonitors,
            'overall_uptime' => $overallUptime,
            'avg_latency' => $avgLatency,
            'incidents_24h' => $incidents,
            'total_checks_24h' => $totalChecks,
        ]);
    }

    /**
     * Execute a health check for a monitor.
     */
    private function executeCheck(Monitor $monitor): MonitorCheck
    {
        $startTime = microtime(true);
        $statusCode = null;
        $isSuccess = false;
        $errorMessage = null;

        try {
            $httpRequest = Http::timeout(600) // 10 minutes
                ->withoutVerifying()
                ->withHeaders($monitor->headers ?? []);

            $response = match (strtoupper($monitor->method)) {
                'POST' => $httpRequest->post($monitor->url, $monitor->body ? json_decode($monitor->body, true) : []),
                'PUT' => $httpRequest->put($monitor->url, $monitor->body ? json_decode($monitor->body, true) : []),
                'PATCH' => $httpRequest->patch($monitor->url, $monitor->body ? json_decode($monitor->body, true) : []),
                'DELETE' => $httpRequest->delete($monitor->url),
                'HEAD' => $httpRequest->head($monitor->url),
                default => $httpRequest->get($monitor->url),
            };

            $statusCode = $response->status();
            $isSuccess = $statusCode === $monitor->expected_status;

            if (!$isSuccess) {
                $errorMessage = "Expected status {$monitor->expected_status}, got {$statusCode}";
            }
        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();
            $isSuccess = false;
        }

        $responseTimeMs = round((microtime(true) - $startTime) * 1000, 2);

        $check = MonitorCheck::create([
            'monitor_id' => $monitor->id,
            'status_code' => $statusCode,
            'response_time_ms' => $responseTimeMs,
            'is_success' => $isSuccess,
            'error_message' => $errorMessage,
            'checked_at' => now(),
        ]);

        $monitor->update(['last_checked_at' => now()]);

        // Send alerts on failure
        if (!$isSuccess && ($monitor->alert_email || $monitor->alert_webhook || $monitor->alert_slack)) {
            $this->sendAlerts($monitor, $check);
        }

        return $check;
    }

    /**
     * Send failure alerts.
     */
    private function sendAlerts(Monitor $monitor, MonitorCheck $check): void
    {
        $payload = [
            'monitor' => $monitor->name,
            'url' => $monitor->url,
            'status_code' => $check->status_code,
            'error' => $check->error_message,
            'checked_at' => $check->checked_at->toIso8601String(),
            'response_time_ms' => $check->response_time_ms,
        ];

        // Webhook alert
        if ($monitor->alert_webhook) {
            MonitorAlert::create([
                'monitor_id' => $monitor->id,
                'monitor_check_id' => $check->id,
                'alert_type' => 'webhook',
                'payload' => $payload,
                'status' => 'pending'
            ]);
        }

        // Slack alert
        if ($monitor->alert_slack) {
            MonitorAlert::create([
                'monitor_id' => $monitor->id,
                'monitor_check_id' => $check->id,
                'alert_type' => 'slack',
                'payload' => [
                    'text' => "🚨 *Monitor Alert: {$monitor->name}*\nURL: {$monitor->url}\nStatus: {$check->status_code}\nError: {$check->error_message}\nTime: {$check->checked_at->toDateTimeString()}",
                ],
                'status' => 'pending'
            ]);
        }

        // Email alert
        if ($monitor->alert_email) {
            MonitorAlert::create([
                'monitor_id' => $monitor->id,
                'monitor_check_id' => $check->id,
                'alert_type' => 'email',
                'payload' => array_merge($payload, ['to_email' => $monitor->alert_email]),
                'status' => 'pending'
            ]);
        }
    }
}

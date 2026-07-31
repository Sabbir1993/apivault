<?php

namespace App\Console\Commands;

use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\MonitorAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class RunMonitorChecks extends Command
{
    protected $signature = 'monitors:run';
    protected $description = 'Run due API monitor health checks';

    public function handle(): int
    {
        $monitors = Monitor::where('is_active', true)->get();
        $checked = 0;

        foreach ($monitors as $monitor) {
            if (!$monitor->isDue()) {
                continue;
            }

            $this->info("Checking: {$monitor->name} ({$monitor->url})");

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
                    $errorMessage = "Expected {$monitor->expected_status}, got {$statusCode}";
                }
            } catch (\Exception $e) {
                $errorMessage = $e->getMessage();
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
            if (!$isSuccess) {
                $this->sendAlerts($monitor, $check);
                $this->warn("  ✗ FAILED: {$errorMessage}");
            } else {
                $this->info("  ✓ OK: {$statusCode} ({$responseTimeMs}ms)");
            }

            $checked++;
        }

        $this->info("Completed: {$checked} monitors checked.");

        return Command::SUCCESS;
    }

    private function sendAlerts(Monitor $monitor, MonitorCheck $check): void
    {
        if ($monitor->alert_webhook) {
            MonitorAlert::create([
                'monitor_id' => $monitor->id,
                'monitor_check_id' => $check->id,
                'alert_type' => 'webhook',
                'payload' => [
                    'monitor' => $monitor->name,
                    'url' => $monitor->url,
                    'status_code' => $check->status_code,
                    'error' => $check->error_message,
                    'checked_at' => $check->checked_at->toIso8601String(),
                ],
                'status' => 'pending'
            ]);
        }

        if ($monitor->alert_slack) {
            MonitorAlert::create([
                'monitor_id' => $monitor->id,
                'monitor_check_id' => $check->id,
                'alert_type' => 'slack',
                'payload' => [
                    'text' => "🚨 *{$monitor->name}* is DOWN\nURL: {$monitor->url}\nError: {$check->error_message}",
                ],
                'status' => 'pending'
            ]);
        }

        if ($monitor->alert_email) {
            MonitorAlert::create([
                'monitor_id' => $monitor->id,
                'monitor_check_id' => $check->id,
                'alert_type' => 'email',
                'payload' => [
                    'monitor' => $monitor->name,
                    'url' => $monitor->url,
                    'status_code' => $check->status_code,
                    'error' => $check->error_message,
                    'checked_at' => $check->checked_at->toIso8601String(),
                    'to_email' => $monitor->alert_email
                ],
                'status' => 'pending'
            ]);
        }
    }
}

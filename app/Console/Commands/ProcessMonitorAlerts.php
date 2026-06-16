<?php

namespace App\Console\Commands;

use App\Models\MonitorAlert;
use App\Mail\MonitorDownAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class ProcessMonitorAlerts extends Command
{
    protected $signature = 'monitor-alerts:process';
    protected $description = 'Process and send pending API monitor alerts (10 per minute)';

    public function handle(): int
    {
        // Fetch up to 10 pending alerts
        $alerts = MonitorAlert::with('monitor')
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->take(10)
            ->get();

        if ($alerts->isEmpty()) {
            $this->info('No pending monitor alerts to process.');
            return Command::SUCCESS;
        }

        $processedCount = 0;

        foreach ($alerts as $alert) {
            $monitor = $alert->monitor;
            if (!$monitor) {
                $alert->update(['status' => 'failed', 'error_message' => 'Monitor no longer exists']);
                continue;
            }

            try {
                if ($alert->alert_type === 'webhook') {
                    Http::timeout(10)->post($monitor->alert_webhook, $alert->payload);
                } elseif ($alert->alert_type === 'slack') {
                    Http::timeout(10)->post($monitor->alert_slack, $alert->payload);
                } elseif ($alert->alert_type === 'email' && isset($alert->payload['to_email'])) {
                    Mail::to($alert->payload['to_email'])->send(new MonitorDownAlert($alert->payload));
                }
                
                $alert->update(['status' => 'sent']);
                $processedCount++;
                $this->info("Sent {$alert->alert_type} alert for monitor: {$monitor->name}");

            } catch (\Exception $e) {
                $alert->update([
                    'status' => 'failed',
                    'error_message' => substr($e->getMessage(), 0, 500)
                ]);
                $this->error("Failed to send {$alert->alert_type} alert for monitor: {$monitor->name}. Error: {$e->getMessage()}");
            }
        }

        $this->info("Successfully processed {$processedCount} monitor alerts.");
        return Command::SUCCESS;
    }
}

<?php

namespace App\Jobs;

use App\Models\Collection;
use App\Models\Run;
use App\Models\RunItem;
use App\Services\RequestExecutionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunCollectionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $run;

    public function __construct(Run $run)
    {
        $this->run = $run;
    }

    public function handle(RequestExecutionService $service): void
    {
        $this->run->update(['status' => 'running', 'started_at' => now()]);

        $collection = $this->run->collection;
        // Flatten requests (simplified, ignoring nested collections for now or assuming flat list)
        // In real app, we'd traverse recursively.
        $requests = $collection->requests()->orderBy('order')->get();

        foreach ($requests as $request) {
            $log = $service->execute($request, $this->run->environment_id ? \App\Models\Environment::find($this->run->environment_id) : null, $this->run->user_id);
            
            RunItem::create([
                'run_id' => $this->run->id,
                'request_id' => $request->id,
                'status' => $log->status_code >= 200 && $log->status_code < 300 ? 'passed' : 'failed',
                'status_code' => $log->status_code,
                'duration_ms' => $log->duration_ms,
                'error_message' => $log->error_message,
            ]);
        }

        $this->run->update(['status' => 'completed', 'completed_at' => now()]);
    }
}

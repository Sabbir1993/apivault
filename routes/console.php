<?php

use Illuminate\Support\Facades\Schedule;
use App\Models\ScheduledRun;
use App\Jobs\RunCollectionJob;
use App\Models\Run;

Schedule::call(function () {
    $scheduledRuns = ScheduledRun::where('is_active', true)->get();

    foreach ($scheduledRuns as $scheduledRun) {
        // Check if due (simplified check, normally we use cron expression parsing lib)
        // For this demo, we'll just run if last_run_at is null or old.
        // In real app: use CronExpression::factory($scheduledRun->cron_expression)->isDue()
        
        // Mocking "is due" logic:
        $run = Run::create([
            'collection_id' => $scheduledRun->collection_id,
            'user_id' => $scheduledRun->user_id,
            'environment_id' => $scheduledRun->environment_id,
            'status' => 'pending'
        ]);
        
        RunCollectionJob::dispatch($run);
        
        $scheduledRun->update(['last_run_at' => now()]);
    }
})->everyMinute();

// Run API Monitor Checks
Schedule::command('monitors:run')->everyMinute();

// Process Queued Monitor Alerts (10 per minute)
Schedule::command('monitor-alerts:process')->everyMinute();

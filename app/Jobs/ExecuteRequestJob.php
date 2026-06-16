<?php

namespace App\Jobs;

use App\Models\Request;
use App\Models\RequestLog;
use App\Services\RequestExecutionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExecuteRequestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $request;
    public $userId;

    public function __construct(Request $request, ?int $userId = null)
    {
        $this->request = $request;
        $this->userId = $userId;
    }

    public function handle(RequestExecutionService $service): void
    {
        $service->execute($this->request, null, $this->userId);
    }
}

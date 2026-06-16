<?php

namespace App\Observers;

use App\Models\MockEndpoint;

class MockEndpointObserver
{
    protected $notificationService;

    public function __construct(\App\Services\NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Handle the MockEndpoint "created" event.
     */
    public function created(MockEndpoint $mockEndpoint): void
    {
        $this->notificationService->notifySharedUsers($mockEndpoint, 'created');
    }

    /**
     * Handle the MockEndpoint "updated" event.
     */
    public function updated(MockEndpoint $mockEndpoint): void
    {
        $this->notificationService->notifySharedUsers($mockEndpoint, 'updated');
    }

    /**
     * Handle the MockEndpoint "deleted" event.
     */
    public function deleted(MockEndpoint $mockEndpoint): void
    {
        $this->notificationService->notifySharedUsers($mockEndpoint, 'deleted');
    }

    /**
     * Handle the MockEndpoint "restored" event.
     */
    public function restored(MockEndpoint $mockEndpoint): void
    {
        //
    }

    /**
     * Handle the MockEndpoint "force deleted" event.
     */
    public function forceDeleted(MockEndpoint $mockEndpoint): void
    {
        //
    }
}

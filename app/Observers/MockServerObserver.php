<?php

namespace App\Observers;

use App\Models\MockServer;

class MockServerObserver
{
    protected $notificationService;

    public function __construct(\App\Services\NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Handle the MockServer "created" event.
     */
    public function created(MockServer $mockServer): void
    {
        $this->notificationService->notifySharedUsers($mockServer, 'created');
    }

    /**
     * Handle the MockServer "updated" event.
     */
    public function updated(MockServer $mockServer): void
    {
        $this->notificationService->notifySharedUsers($mockServer, 'updated');
    }

    /**
     * Handle the MockServer "deleted" event.
     */
    public function deleted(MockServer $mockServer): void
    {
        $this->notificationService->notifySharedUsers($mockServer, 'deleted');
    }

    /**
     * Handle the MockServer "restored" event.
     */
    public function restored(MockServer $mockServer): void
    {
        //
    }

    /**
     * Handle the MockServer "force deleted" event.
     */
    public function forceDeleted(MockServer $mockServer): void
    {
        //
    }
}

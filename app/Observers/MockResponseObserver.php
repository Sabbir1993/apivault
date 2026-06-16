<?php

namespace App\Observers;

use App\Models\MockResponse;

class MockResponseObserver
{
    protected $notificationService;

    public function __construct(\App\Services\NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Handle the MockResponse "created" event.
     */
    public function created(MockResponse $mockResponse): void
    {
        $this->notificationService->notifySharedUsers($mockResponse, 'created');
    }

    /**
     * Handle the MockResponse "updated" event.
     */
    public function updated(MockResponse $mockResponse): void
    {
        $this->notificationService->notifySharedUsers($mockResponse, 'updated');
    }

    /**
     * Handle the MockResponse "deleted" event.
     */
    public function deleted(MockResponse $mockResponse): void
    {
        $this->notificationService->notifySharedUsers($mockResponse, 'deleted');
    }

    /**
     * Handle the MockResponse "restored" event.
     */
    public function restored(MockResponse $mockResponse): void
    {
        //
    }

    /**
     * Handle the MockResponse "force deleted" event.
     */
    public function forceDeleted(MockResponse $mockResponse): void
    {
        //
    }
}

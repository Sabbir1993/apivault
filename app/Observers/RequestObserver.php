<?php

namespace App\Observers;

use App\Models\Request;

class RequestObserver
{
    protected $notificationService;

    public function __construct(\App\Services\NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Handle the Request "created" event.
     */
    public function created(Request $request): void
    {
        $this->notificationService->notifySharedUsers($request, 'created');
    }

    /**
     * Handle the Request "updated" event.
     */
    public function updated(Request $request): void
    {
        $this->notificationService->notifySharedUsers($request, 'updated');
    }

    /**
     * Handle the Request "deleted" event.
     */
    public function deleted(Request $request): void
    {
        $this->notificationService->notifySharedUsers($request, 'deleted');
    }

    /**
     * Handle the Request "restored" event.
     */
    public function restored(Request $request): void
    {
        //
    }

    /**
     * Handle the Request "force deleted" event.
     */
    public function forceDeleted(Request $request): void
    {
        //
    }
}

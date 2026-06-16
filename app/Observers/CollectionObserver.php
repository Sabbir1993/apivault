<?php

namespace App\Observers;

use App\Models\Collection;

class CollectionObserver
{
    protected $notificationService;

    public function __construct(\App\Services\NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Handle the Collection "created" event.
     */
    public function created(Collection $collection): void
    {
        $this->notificationService->notifySharedUsers($collection, 'created');
    }

    /**
     * Handle the Collection "updated" event.
     */
    public function updated(Collection $collection): void
    {
        $this->notificationService->notifySharedUsers($collection, 'updated');
    }

    /**
     * Handle the Collection "deleted" event.
     */
    public function deleted(Collection $collection): void
    {
        $this->notificationService->notifySharedUsers($collection, 'deleted');
    }

    /**
     * Handle the Collection "restored" event.
     */
    public function restored(Collection $collection): void
    {
        //
    }

    /**
     * Handle the Collection "force deleted" event.
     */
    public function forceDeleted(Collection $collection): void
    {
        //
    }
}

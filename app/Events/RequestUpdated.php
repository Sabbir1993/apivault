<?php

namespace App\Events;

use App\Models\Request;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RequestUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('workspace.' . $this->request->collection->workspace_id),
        ];
    }
    
    public function broadcastAs()
    {
        return 'request.updated';
    }

    /**
     * Include updater metadata in the broadcast payload.
     * The frontend uses updated_by to ignore its own saves (self-filter)
     * and updater_name to display in the conflict banner.
     */
    public function broadcastWith(): array
    {
        return [
            'request' => array_merge($this->request->toArray(), [
                'updated_by'   => $this->request->updated_by   ?? null,
                'updater_name' => $this->request->updater_name ?? null,
            ]),
        ];
    }
}

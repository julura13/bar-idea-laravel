<?php

namespace App\Events;

use App\Models\Controller;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ControllerStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Controller $controller,
        public string $status
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('client.' . $this->controller->client_id),
            new PrivateChannel('controller.' . $this->controller->id),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'controller_id' => $this->controller->id,
            'status' => $this->status,
            'last_seen_at' => $this->controller->last_seen_at,
        ];
    }
}

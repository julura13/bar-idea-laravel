<?php

namespace App\Events;

use App\Models\Command;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CommandResponseReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Command $command
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('client.' . $this->command->controller->client_id),
            new PrivateChannel('controller.' . $this->command->controller_id),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'command_id' => $this->command->id,
            'status' => $this->command->status,
            'response' => $this->command->response,
            'completed_at' => $this->command->completed_at,
        ];
    }
}

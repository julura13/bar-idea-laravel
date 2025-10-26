<?php

namespace App\Events;

use App\Models\WeightReading;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WeightReadingReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public WeightReading $weightReading
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('client.' . $this->weightReading->weighModule->controller->client_id),
            new PrivateChannel('module.' . $this->weightReading->weigh_module_id),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'module_id' => $this->weightReading->weigh_module_id,
            'weight_value' => $this->weightReading->weight_value,
            'unit' => $this->weightReading->unit,
            'read_at' => $this->weightReading->read_at,
        ];
    }
}

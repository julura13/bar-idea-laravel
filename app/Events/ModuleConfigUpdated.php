<?php

namespace App\Events;

use App\Models\WeighModule;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ModuleConfigUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public WeighModule $module
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('client.' . $this->module->controller->client_id),
            new PrivateChannel('module.' . $this->module->id),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'module_id' => $this->module->id,
            'name' => $this->module->name,
            'default_led_color' => $this->module->default_led_color,
            'is_active' => $this->module->is_active,
        ];
    }
}

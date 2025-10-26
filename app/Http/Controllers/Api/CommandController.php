<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Command;
use App\Models\WeighModule;
use Illuminate\Http\Request;

class CommandController extends Controller
{
    public function send(Request $request, $moduleId)
    {
        $module = WeighModule::whereHas('controller', function($query) use ($request) {
            $query->where('client_id', $request->user()->id);
        })->findOrFail($moduleId);

        $request->validate([
            'command_type' => 'required|in:READ,LED,CAL,TARE,BAUD',
            'command_payload' => 'required|string',
        ]);

        $command = $module->controller->commands()->create([
            'bus_channel' => $module->bus_channel,
            'address' => $module->address,
            'command_type' => $request->command_type,
            'command_payload' => $request->command_payload,
        ]);

        // Send command to controller via WebSocket
        $websocketHandler = app(\App\Services\ControllerWebSocketHandler::class);
        $websocketCommand = [
            'type' => 'command',
            'bus' => $module->bus_channel,
            'address' => $module->address,
            'command' => $request->command_payload,
        ];
        
        $sent = $websocketHandler->sendCommand($module->controller_id, $websocketCommand);
        
        if ($sent) {
            $command->update(['status' => 'sent', 'sent_at' => now()]);
        }

        return response()->json([
            'command' => $command,
            'message' => 'Command queued for sending'
        ], 202);
    }

    public function status(Request $request, $commandId)
    {
        $command = Command::whereHas('controller', function($query) use ($request) {
            $query->where('client_id', $request->user()->id);
        })->findOrFail($commandId);

        return response()->json($command);
    }

    public function history(Request $request, $controllerId)
    {
        $controller = $request->user()->controllers()->findOrFail($controllerId);
        
        $commands = $controller->commands()
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return response()->json($commands);
    }
}

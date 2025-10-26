<?php

namespace App\Services;

use App\Models\Controller;
use App\Models\WeightReading;
use App\Models\Command;
use App\Events\ControllerStatusChanged;
use App\Events\WeightReadingReceived;
use App\Events\CommandResponseReceived;
use Illuminate\Support\Facades\Log;
use React\Socket\Server;
use React\EventLoop\Loop;
use React\Stream\ReadableResourceStream;
use React\Stream\WritableResourceStream;

class ControllerWebSocketHandler
{
    private $loop;
    private $server;
    private $connections = [];
    private $controllers = [];

    public function __construct()
    {
        $this->loop = Loop::get();
    }

    public function start($port = 6001)
    {
        $this->server = new Server($this->loop);
        
        $this->server->on('connection', function ($connection) {
            $this->handleConnection($connection);
        });

        $this->server->listen($port);
        
        Log::info("WebSocket server started on port {$port}");
        $this->loop->run();
    }

    private function handleConnection($connection)
    {
        $connectionId = spl_object_hash($connection);
        $this->connections[$connectionId] = $connection;

        Log::info("New connection: {$connectionId}");

        $connection->on('data', function ($data) use ($connection, $connectionId) {
            $this->handleMessage($connection, $connectionId, $data);
        });

        $connection->on('close', function () use ($connectionId) {
            $this->handleDisconnection($connectionId);
        });

        $connection->on('error', function ($error) use ($connectionId) {
            Log::error("Connection error for {$connectionId}: " . $error->getMessage());
        });
    }

    private function handleMessage($connection, $connectionId, $data)
    {
        try {
            $message = json_decode($data, true);
            
            if (!$message) {
                Log::warning("Invalid JSON received from {$connectionId}");
                return;
            }

            switch ($message['type']) {
                case 'auth':
                    $this->handleAuth($connection, $connectionId, $message);
                    break;
                case 'weight_reading':
                    $this->handleWeightReading($connection, $connectionId, $message);
                    break;
                case 'command_response':
                    $this->handleCommandResponse($connection, $connectionId, $message);
                    break;
                default:
                    Log::warning("Unknown message type from {$connectionId}: " . $message['type']);
            }
        } catch (\Exception $e) {
            Log::error("Error handling message from {$connectionId}: " . $e->getMessage());
        }
    }

    private function handleAuth($connection, $connectionId, $message)
    {
        $macAddress = $message['mac_address'] ?? null;
        
        if (!$macAddress) {
            $this->sendError($connection, 'MAC address required');
            return;
        }

        $controller = Controller::where('mac_address', $macAddress)->first();
        
        if (!$controller) {
            $this->sendError($connection, 'Controller not found');
            return;
        }

        // Update controller status
        $controller->update([
            'status' => 'online',
            'last_seen_at' => now(),
            'ip_address' => $connection->getRemoteAddress(),
        ]);

        $this->controllers[$connectionId] = $controller;
        
        // Broadcast status change
        event(new ControllerStatusChanged($controller, 'online'));

        $this->sendSuccess($connection, 'Authenticated successfully');
        
        Log::info("Controller {$controller->name} ({$macAddress}) authenticated");
    }

    private function handleWeightReading($connection, $connectionId, $message)
    {
        if (!isset($this->controllers[$connectionId])) {
            $this->sendError($connection, 'Not authenticated');
            return;
        }

        $controller = $this->controllers[$connectionId];
        
        $reading = WeightReading::create([
            'weigh_module_id' => $message['module_id'],
            'weight_value' => $message['weight'],
            'unit' => $message['unit'] ?? 'g',
            'read_at' => now(),
        ]);

        // Broadcast weight reading
        event(new WeightReadingReceived($reading));
        
        Log::info("Weight reading received: {$reading->weight_value}{$reading->unit} from module {$reading->weigh_module_id}");
    }

    private function handleCommandResponse($connection, $connectionId, $message)
    {
        if (!isset($this->controllers[$connectionId])) {
            $this->sendError($connection, 'Not authenticated');
            return;
        }

        $controller = $this->controllers[$connectionId];
        
        $command = Command::where('controller_id', $controller->id)
            ->where('status', 'sent')
            ->latest()
            ->first();

        if ($command) {
            $command->update([
                'status' => $message['success'] ? 'completed' : 'failed',
                'response' => $message['response'] ?? null,
                'completed_at' => now(),
            ]);

            // Broadcast command response
            event(new CommandResponseReceived($command));
            
            Log::info("Command response received: " . ($message['success'] ? 'success' : 'failed'));
        }
    }

    private function handleDisconnection($connectionId)
    {
        if (isset($this->controllers[$connectionId])) {
            $controller = $this->controllers[$connectionId];
            
            $controller->update([
                'status' => 'offline',
            ]);

            // Broadcast status change
            event(new ControllerStatusChanged($controller, 'offline'));
            
            Log::info("Controller {$controller->name} disconnected");
        }

        unset($this->connections[$connectionId]);
        unset($this->controllers[$connectionId]);
    }

    public function sendCommand($controllerId, $command)
    {
        $controller = Controller::find($controllerId);
        if (!$controller) {
            return false;
        }

        // Find connection for this controller
        $connectionId = array_search($controller, $this->controllers);
        if (!$connectionId || !isset($this->connections[$connectionId])) {
            return false;
        }

        $connection = $this->connections[$connectionId];
        $message = json_encode($command);
        $connection->write($message);
        
        return true;
    }

    private function sendError($connection, $message)
    {
        $response = json_encode([
            'type' => 'error',
            'message' => $message
        ]);
        $connection->write($response);
    }

    private function sendSuccess($connection, $message)
    {
        $response = json_encode([
            'type' => 'success',
            'message' => $message
        ]);
        $connection->write($response);
    }
}

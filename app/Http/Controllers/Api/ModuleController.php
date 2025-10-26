<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WeighModule;
use App\Models\WeightReading;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModuleController extends Controller
{
    public function index(Request $request, $controllerId)
    {
        $controller = $request->user()->controllers()->findOrFail($controllerId);
        $modules = $controller->weighModules()->with('latestReading')->get();

        return response()->json($modules);
    }

    public function store(Request $request, $controllerId)
    {
        $controller = $request->user()->controllers()->findOrFail($controllerId);

        $request->validate([
            'bus_channel' => 'required|in:A,B',
            'address' => 'required|integer|min:1|max:31',
            'name' => 'required|string|max:255',
            'default_led_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'calibration_weight' => 'nullable|numeric|min:0',
            'tare_offset' => 'nullable|numeric',
        ]);

        $module = $controller->weighModules()->create([
            'bus_channel' => $request->bus_channel,
            'address' => $request->address,
            'name' => $request->name,
            'default_led_color' => $request->default_led_color ?? '#00FF00',
            'calibration_weight' => $request->calibration_weight,
            'tare_offset' => $request->tare_offset ?? 0,
        ]);

        return response()->json($module, 201);
    }

    public function show(Request $request, $id)
    {
        $module = WeighModule::whereHas('controller', function($query) use ($request) {
            $query->where('client_id', $request->user()->id);
        })->with('latestReading')->findOrFail($id);

        return response()->json($module);
    }

    public function update(Request $request, $id)
    {
        $module = WeighModule::whereHas('controller', function($query) use ($request) {
            $query->where('client_id', $request->user()->id);
        })->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'default_led_color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'calibration_weight' => 'nullable|numeric|min:0',
            'tare_offset' => 'nullable|numeric',
            'is_active' => 'boolean',
        ]);

        $module->update($request->only([
            'name', 'default_led_color', 'calibration_weight', 
            'tare_offset', 'is_active'
        ]));

        return response()->json($module);
    }

    public function destroy(Request $request, $id)
    {
        $module = WeighModule::whereHas('controller', function($query) use ($request) {
            $query->where('client_id', $request->user()->id);
        })->findOrFail($id);

        $module->delete();

        return response()->json(['message' => 'Module deleted successfully']);
    }

    public function readings(Request $request, $id)
    {
        $module = WeighModule::whereHas('controller', function($query) use ($request) {
            $query->where('client_id', $request->user()->id);
        })->findOrFail($id);

        $query = $module->weightReadings()->orderBy('read_at', 'desc');

        if ($request->has('from')) {
            $query->where('read_at', '>=', $request->from);
        }

        if ($request->has('to')) {
            $query->where('read_at', '<=', $request->to);
        }

        if ($request->has('limit')) {
            $query->limit($request->limit);
        }

        $readings = $query->get();

        return response()->json($readings);
    }

    public function stats(Request $request, $id)
    {
        $module = WeighModule::whereHas('controller', function($query) use ($request) {
            $query->where('client_id', $request->user()->id);
        })->findOrFail($id);

        $stats = [
            'total_readings' => $module->weightReadings()->count(),
            'latest_reading' => $module->latestReading,
            'avg_weight_24h' => $module->weightReadings()
                ->where('read_at', '>=', now()->subDay())
                ->avg('weight_value'),
            'max_weight_24h' => $module->weightReadings()
                ->where('read_at', '>=', now()->subDay())
                ->max('weight_value'),
            'min_weight_24h' => $module->weightReadings()
                ->where('read_at', '>=', now()->subDay())
                ->min('weight_value'),
        ];

        return response()->json($stats);
    }
}

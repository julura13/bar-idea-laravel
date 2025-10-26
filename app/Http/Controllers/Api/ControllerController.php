<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Controller as ControllerModel;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ControllerController extends Controller
{
    public function index(Request $request)
    {
        $controllers = $request->user()->controllers()->with(['weighModules' => function($query) {
            $query->with('latestReading');
        }])->get();

        return response()->json($controllers);
    }

    public function store(Request $request)
    {
        $request->validate([
            'mac_address' => 'required|string|unique:controllers,mac_address',
            'name' => 'required|string|max:255',
        ]);

        $controller = $request->user()->controllers()->create([
            'mac_address' => $request->mac_address,
            'name' => $request->name,
        ]);

        return response()->json($controller, 201);
    }

    public function show(Request $request, $id)
    {
        $controller = $request->user()->controllers()
            ->with(['weighModules' => function($query) {
                $query->with('latestReading');
            }])
            ->findOrFail($id);

        return response()->json($controller);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $controller = $request->user()->controllers()->findOrFail($id);
        $controller->update($request->only('name'));

        return response()->json($controller);
    }

    public function destroy(Request $request, $id)
    {
        $controller = $request->user()->controllers()->findOrFail($id);
        $controller->delete();

        return response()->json(['message' => 'Controller deleted successfully']);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\VehicleRequest;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:80']]);
        $q = trim((string) ($filters['q'] ?? ''));

        $vehicles = Vehicle::with('currentZone')
            ->when($q !== '', fn ($query) => $query->searchPlate($q), fn ($query) => $query->latest('id'))
            ->paginate(25)
            ->withQueryString();

        return view('vehicles.index', compact('vehicles', 'q'));
    }

    public function create()
    {
        return view('vehicles.form', ['vehicle' => new Vehicle(['vehicle_type' => 'car', 'permit_category' => 'supplier', 'note_level' => 'info'])]);
    }

    public function store(VehicleRequest $request)
    {
        $vehicle = Vehicle::create($request->vehicleData());

        return redirect()->route('vehicles.index', ['q' => $vehicle->plate_number])
            ->with('status', 'تمت إضافة المركبة ' . $vehicle->plate_number);
    }

    public function edit(Vehicle $vehicle)
    {
        return view('vehicles.form', compact('vehicle'));
    }

    public function update(VehicleRequest $request, Vehicle $vehicle)
    {
        $vehicle->update($request->vehicleData());

        return redirect()->route('vehicles.index', ['q' => $vehicle->plate_number])
            ->with('status', 'تم تحديث بيانات المركبة.');
    }

    public function destroy(Vehicle $vehicle)
    {
        $vehicle->delete();

        return redirect()->route('vehicles.index')->with('status', 'تم حذف المركبة.');
    }

    /** البحث الفوري (AJAX): GET /api/vehicles/search?q=... */
    public function search(Request $request): JsonResponse
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:80']]);
        $vehicles = Vehicle::with('currentZone')
            ->searchPlate((string) ($filters['q'] ?? ''))
            ->limit(10)
            ->get()
            ->map->toCard();

        return response()->json(['vehicles' => $vehicles]);
    }
}

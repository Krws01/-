<?php

namespace App\Http\Controllers;

use App\Exceptions\OccupancyException;
use App\Models\Event;
use App\Models\ParkingZone;
use App\Models\Vehicle;
use App\Services\OccupancyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OccupancyController extends Controller
{
    public function __construct(private OccupancyService $occupancy)
    {
    }

    /** لوحة غرفة العمليات. */
    public function board()
    {
        $event = Event::active();

        return view('board', ['event' => $event, 'zones' => ParkingZone::stateForEvent($event)]);
    }

    public function state(): JsonResponse
    {
        return response()->json([
            'zones' => ParkingZone::stateForEvent(Event::active()),
            'at'    => now()->format('H:i:s'),
        ]);
    }

    /** تسجيل دخول/خروج مركبة معروفة. */
    public function movement(Request $request, Vehicle $vehicle): JsonResponse
    {
        $data = $request->validate([
            'zone_id'     => ['required', 'integer', 'exists:parking_zones,id'],
            'type'        => ['required', 'in:entry,exit'],
            'force'       => ['sometimes', 'boolean'],
            'client_uuid' => ['nullable', 'uuid'],
            'notes'       => ['nullable', 'string', 'max:255'],
        ]);

        $zone = $this->activeZone((int) $data['zone_id']);

        return $this->run(function () use ($zone, $data, $vehicle, $request) {
            $this->occupancy->record(
                $zone, $data['type'], $vehicle, $request->user(),
                $data['client_uuid'] ?? null, $data['notes'] ?? null, (bool) ($data['force'] ?? false)
            );

            return ['vehicle' => $vehicle->fresh('currentZone')->toCard()];
        });
    }

    /** تعديل سريع لعدد مركبات المنطقة. */
    public function adjust(Request $request, ParkingZone $zone): JsonResponse
    {
        $data = $request->validate([
            'delta'       => ['required', 'integer', 'between:-999,999', 'not_in:0'],
            'client_uuid' => ['nullable', 'uuid'],
        ]);

        $zone = $this->activeZone($zone->id);

        return $this->run(function () use ($zone, $data, $request) {
            $this->occupancy->adjust($zone, (int) $data['delta'], $request->user(), $data['client_uuid'] ?? null);

            return ['zone' => $zone->fresh()->toState()];
        }, false);
    }

    /** تصحيح العدّاد برقم محدد. */
    public function set(Request $request, ParkingZone $zone): JsonResponse
    {
        $data = $request->validate(['count' => ['required', 'integer', 'min:0', 'max:100000']]);

        $zone = $this->activeZone($zone->id);

        return $this->run(function () use ($zone, $data, $request) {
            $this->occupancy->setCount($zone, (int) $data['count'], $request->user());

            return [];
        });
    }

    /** المنطقة يجب أن تتبع الفعالية النشطة. */
    private function activeZone(int $zoneId): ParkingZone
    {
        $event = Event::active();
        abort_unless($event, 422, 'لا توجد فعالية نشطة.');

        return ParkingZone::where('event_id', $event->id)->findOrFail($zoneId);
    }

    private function run(callable $action, bool $includeZones = true): JsonResponse
    {
        try {
            $extra = $action();
        } catch (OccupancyException $e) {
            return response()->json([
                'ok'      => false,
                'message' => $e->getMessage(),
                'confirm' => $e->needsConfirm,
            ], 422);
        }

        return response()->json(array_merge(
            ['ok' => true],
            $includeZones ? ['zones' => ParkingZone::stateForEvent(Event::active())] : [],
            $extra
        ));
    }
}

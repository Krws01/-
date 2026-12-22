<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\ParkingZone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZoneController extends Controller
{
    public function index()
    {
        $event = Event::active();

        return view('zones.index', [
            'event' => $event,
            'zones' => $event ? $event->zones()->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $event = Event::active();
        abort_unless($event, 422, 'لا توجد فعالية نشطة.');

        $data = $this->validated($request, $event->id);
        $event->zones()->create($data);

        return back()->with('status', 'تمت إضافة المنطقة.');
    }

    public function update(Request $request, ParkingZone $zone)
    {
        $zone->update($this->validated($request, $zone->event_id, $zone->id));

        return back()->with('status', 'تم حفظ المنطقة ' . $zone->name);
    }

    public function destroy(ParkingZone $zone)
    {
        $zone->delete();

        return back()->with('status', 'تم حذف المنطقة.');
    }

    private function validated(Request $request, int $eventId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name'            => ['required', 'string', 'max:100'],
            'code'            => ['required', 'alpha_dash', 'max:20',
                                  Rule::unique('parking_zones', 'code')->where('event_id', $eventId)->ignore($ignoreId)],
            'zone_type'       => ['required', Rule::in(array_keys(ParkingZone::TYPES))],
            'capacity'        => ['required', 'integer', 'min:0', 'max:100000'],
            'alert_threshold' => ['required', 'integer', 'min:1', 'max:100'],
            'sort_order'      => ['nullable', 'integer', 'min:0', 'max:65000'],
            'lat'             => ['nullable', 'numeric', 'between:-90,90'],
            'lng'             => ['nullable', 'numeric', 'between:-180,180'],
            'radius_m'        => ['nullable', 'integer', 'min:10', 'max:5000'],
        ], [
            'name.required'     => 'اسم المنطقة مطلوب.',
            'code.required'     => 'رمز المنطقة مطلوب.',
            'code.alpha_dash'   => 'الرمز: أحرف إنجليزية وأرقام و - _ فقط.',
            'code.unique'       => 'هذا الرمز مستخدم في فعالية.',
            'capacity.required' => 'السعة مطلوبة.',
        ]) + ['sort_order' => (int) $request->input('sort_order', 0)];
    }
}

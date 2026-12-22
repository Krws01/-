<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\ParkingZone;

class FieldController extends Controller
{
    /** شاشة الميدان (الجوال): البحث السريع + عدّاد المنطقة. */
    public function index()
    {
        $event = Event::active();

        return view('field', [
            'event' => $event,
            'zones' => ParkingZone::stateForEvent($event),
        ]);
    }
}

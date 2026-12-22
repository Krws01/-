<?php

namespace App\Http\Controllers;

use App\Models\EventMember;
use App\Models\Shift;
use App\Support\AttendanceRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    /** صفحة «حضوري»: ورديات المستخدم وأزرار الحضور والانصراف. */
    public function mine(Request $request)
    {
        $uid = $request->user()->id;

        return view('attendance.mine', [
            'upcoming' => Shift::with(['event', 'zone'])->where('user_id', $uid)
                ->where(fn ($query) => $query->where('ends_at', '>=', now())
                    ->orWhere(fn ($open) => $open->whereNotNull('check_in_at')->whereNull('check_out_at')))
                ->orderBy('starts_at')->get(),
            'past'     => Shift::with(['event', 'zone'])->where('user_id', $uid)->where('ends_at', '<', now())
                ->where(fn ($query) => $query->whereNull('check_in_at')->orWhereNotNull('check_out_at'))
                ->latest('starts_at')->limit(30)->get(),
            'early'    => (int) config('ops.attendance_early_minutes'),
            'grace'    => (int) config('ops.attendance_grace_minutes'),
        ]);
    }

    public function checkIn(Request $request, Shift $shift): JsonResponse
    {
        $this->authorizeShift($request, $shift);

        if ($shift->check_in_at) {
            return $this->fail('تم تسجيل حضورك لهذه الوردية مسبقاً.');
        }
        if (in_array($shift->attendance_status, ['absent', 'excused'], true)) {
            return $this->fail('الوردية مسجّلة «' . Shift::STATUSES[$shift->attendance_status] . '». تواصل مع المشرف.');
        }
        $early = (int) config('ops.attendance_early_minutes');
        $state = AttendanceRules::windowState($shift->starts_at, $shift->ends_at, now(), $early);
        if ($state === 'too_early') {
            return $this->fail("تسجيل الحضور يفتح قبل بداية الوردية بـ {$early} دقيقة.");
        }
        if ($state === 'ended') {
            return $this->fail('انتهت الوردية. تواصل مع المشرف لتسجيل حضورك يدوياً.');
        }

        $loc = $this->location($request);
        $zone = $shift->zone;
        $geo = AttendanceRules::geoStatus(
            $loc['lat'], $loc['lng'],
            $zone?->lat !== null ? (float) $zone->lat : null, $zone?->lng !== null ? (float) $zone->lng : null,
            $zone?->radius_m, $loc['accuracy']
        );

        if ($geo === 'outside' && config('ops.attendance_strict_geo')) {
            return $this->fail('أنت خارج نطاق ' . ($zone->name ?? 'المنطقة') . '. اقترب من نقطتك ثم أعد المحاولة.');
        }

        $result = DB::transaction(function () use ($shift, $loc, $geo) {
            $locked = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();

            if ($locked->check_in_at) {
                return ['error' => 'تم تسجيل حضورك لهذه الوردية مسبقاً.'];
            }
            if (in_array($locked->attendance_status, ['absent', 'excused'], true)) {
                return ['error' => 'الوردية مسجّلة «' . Shift::STATUSES[$locked->attendance_status] . '». تواصل مع المشرف.'];
            }

            $early = (int) config('ops.attendance_early_minutes');
            $state = AttendanceRules::windowState($locked->starts_at, $locked->ends_at, now(), $early);
            if ($state === 'too_early') {
                return ['error' => "تسجيل الحضور يفتح قبل بداية الوردية بـ {$early} دقيقة."];
            }
            if ($state === 'ended') {
                return ['error' => 'انتهت الوردية. تواصل مع المشرف لتسجيل حضورك يدوياً.'];
            }

            $now = now();
            $status = AttendanceRules::classify($locked->starts_at, $now, (int) config('ops.attendance_grace_minutes'));
            $locked->update([
                'check_in_at'       => $now,
                'check_in_lat'      => $loc['lat'],
                'check_in_lng'      => $loc['lng'],
                'check_in_accuracy' => $loc['accuracy'],
                'check_in_geo'      => $geo,
                'attendance_status' => $status,
            ]);

            return ['status' => $status];
        });

        if (isset($result['error'])) {
            return $this->fail($result['error']);
        }

        $warning = match ($geo) {
            'outside'     => 'تنبيه: موقعك خارج نطاق المنطقة وسيظهر ذلك للمشرف.',
            'no_location' => 'تنبيه: لم يتم تحديد موقعك (فعّل الموقع) وسيظهر ذلك للمشرف.',
            default       => null,
        };

        return response()->json([
            'ok'      => true,
            'message' => $result['status'] === 'late' ? 'تم تسجيل حضورك متأخرًا.' : 'تم تسجيل حضورك.',
            'warning' => $warning,
        ]);
    }

    public function checkOut(Request $request, Shift $shift): JsonResponse
    {
        $this->authorizeShift($request, $shift);

        if (!$shift->check_in_at) {
            return $this->fail('سجّل الحضور أولاً.');
        }
        if ($shift->check_out_at) {
            return $this->fail('تم تسجيل انصرافك مسبقاً.');
        }

        $loc = $this->location($request);
        $zone = $shift->zone;

        $geo = AttendanceRules::geoStatus(
            $loc['lat'], $loc['lng'],
            $zone?->lat !== null ? (float) $zone->lat : null, $zone?->lng !== null ? (float) $zone->lng : null,
            $zone?->radius_m, $loc['accuracy']
        );
        $error = DB::transaction(function () use ($shift, $loc, $geo) {
            $locked = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if (!$locked->check_in_at) {
                return 'سجّل الحضور أولاً.';
            }
            if ($locked->check_out_at) {
                return 'تم تسجيل انصرافك مسبقاً.';
            }

            $locked->update([
                'check_out_at'  => now(),
                'check_out_lat' => $loc['lat'],
                'check_out_lng' => $loc['lng'],
                'check_out_geo' => $geo,
            ]);

            return null;
        });

        if ($error) {
            return $this->fail($error);
        }

        return response()->json(['ok' => true, 'message' => 'تم تسجيل انصرافك. شكراً لك.']);
    }

    private function authorizeShift(Request $request, Shift $shift): void
    {
        abort_unless($shift->user_id === $request->user()->id, 403, 'هذه الوردية ليست لك.');
        abort_unless(
            EventMember::where('event_id', $shift->event_id)->where('user_id', $shift->user_id)->where('status', 'accepted')->exists(),
            403, 'لست عضواً معتمداً في هذه الفعالية.'
        );
    }

    /** @return array{lat: ?float, lng: ?float, accuracy: ?int} */
    private function location(Request $request): array
    {
        $v = $request->validate([
            'lat'      => ['nullable', 'numeric', 'between:-90,90'],
            'lng'      => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $has = isset($v['lat'], $v['lng']);

        return [
            'lat'      => $has ? (float) $v['lat'] : null,
            'lng'      => $has ? (float) $v['lng'] : null,
            'accuracy' => isset($v['accuracy']) ? (int) $v['accuracy'] : null,
        ];
    }

    private function fail(string $message): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => $message], 422);
    }
}

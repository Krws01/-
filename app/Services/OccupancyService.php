<?php

namespace App\Services;

use App\Exceptions\OccupancyException;
use App\Models\ParkingZone;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMovement;
use Illuminate\Support\Facades\DB;

/**
 * كل تغيير في إشغال المواقف يمر من هنا:
 *  - داخل Transaction مع قفل الصفوف لمنع تعارض مشرفين يضغطون في نفس اللحظة
 *  - يُسجَّل كل تغيير في vehicle_movements (delta) ليمكن إعادة حساب العدّاد والتدقيق
 *  - client_uuid يمنع تكرار العملية عند إعادة الإرسال (أساس العمل بدون إنترنت لاحقاً)
 */
class OccupancyService
{
    /** تسجيل دخول/خروج (لمركبة معروفة أو عدّ سريع بدون لوحة). */
    public function record(
        ParkingZone $zone,
        string $type,
        ?Vehicle $vehicle = null,
        ?User $by = null,
        ?string $uuid = null,
        ?string $notes = null,
        bool $force = false,
    ): VehicleMovement {
        return DB::transaction(function () use ($zone, $type, $vehicle, $by, $uuid, $notes, $force) {
            if ($uuid && ($dup = VehicleMovement::where('client_uuid', $uuid)->first())) {
                return $dup;
            }

            if ($vehicle) {
                $vehicle = Vehicle::whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
            }

            if ($type === 'entry') {
                $this->guardEntry($vehicle, $zone, $force);

                // مركبة داخل منطقة أخرى: خروج تلقائي من السابقة ثم دخول الجديدة
                if ($vehicle && $vehicle->is_inside && $vehicle->current_zone_id
                    && (int) $vehicle->current_zone_id !== (int) $zone->id
                    && ($old = ParkingZone::find($vehicle->current_zone_id))) {
                    $this->apply($old, 'exit', -1, $vehicle, $by, null, 'خروج تلقائي عند الانتقال لمنطقة أخرى');
                }

                $move = $this->apply($zone, 'entry', 1, $vehicle, $by, $uuid, $notes);

                $vehicle?->update(['is_inside' => true, 'current_zone_id' => $zone->id]);

                return $move;
            }

            // خروج: تُخصم من المنطقة التي سُجّلت فيها المركبة فعلاً
            if ($vehicle && $vehicle->is_inside && $vehicle->current_zone_id) {
                $zone = ParkingZone::findOrFail($vehicle->current_zone_id);
            } elseif ($vehicle && !$force) {
                throw new OccupancyException('المركبة غير مسجّلة داخل الموقع.', true);
            }

            $move = $this->apply($zone, 'exit', -1, $vehicle, $by, $uuid, $notes);

            $vehicle?->update(['is_inside' => false, 'current_zone_id' => null]);

            return $move;
        });
    }

    /** تعديل سريع لعدد مركبات المنطقة دون ربطها بلوحات. */
    public function adjust(ParkingZone $zone, int $delta, ?User $by = null, ?string $uuid = null): VehicleMovement
    {
        return DB::transaction(function () use ($zone, $delta, $by, $uuid) {
            if ($uuid && ($duplicate = VehicleMovement::where('client_uuid', $uuid)->first())) {
                return $duplicate;
            }

            $zone = ParkingZone::whereKey($zone->id)->lockForUpdate()->firstOrFail();
            $newCount = (int) $zone->current_count + $delta;

            if ($newCount < 0) {
                throw new OccupancyException('عدّاد المنطقة صفر، لا يمكن تسجيل خروج.');
            }

            $zone->update(['current_count' => $newCount]);

            return VehicleMovement::create([
                'zone_id'       => $zone->id,
                'movement_type' => $delta > 0 ? 'entry' : 'exit',
                'delta'         => $delta,
                'recorded_by'   => $by?->id,
                'recorded_at'   => now(),
                'client_uuid'   => $uuid,
            ]);
        });
    }

    /** تصحيح العدّاد إلى رقم محدد (مثلاً بعد جرد ميداني). */
    public function setCount(ParkingZone $zone, int $count, ?User $by = null, ?string $notes = null): ?VehicleMovement
    {
        return DB::transaction(function () use ($zone, $count, $by, $notes) {
            $zone = ParkingZone::whereKey($zone->id)->lockForUpdate()->firstOrFail();
            $old = (int) $zone->current_count;
            $delta = $count - $old;

            if ($delta === 0) {
                return null;
            }

            $zone->update(['current_count' => $count]);

            return VehicleMovement::create([
                'zone_id'       => $zone->id,
                'movement_type' => 'adjust',
                'delta'         => $delta,
                'recorded_by'   => $by?->id,
                'recorded_at'   => now(),
                'notes'         => $notes ?? "تصحيح العدّاد من {$old} إلى {$count}",
            ]);
        });
    }

    /**
     * يقارن عدّاد كل منطقة بمجموع حركاتها.
     * @return array<int, array{zone: string, stored: int, computed: int}> المناطق غير المتطابقة
     */
    public function reconcile(bool $fix = false): array
    {
        $diffs = [];

        foreach (ParkingZone::all() as $zone) {
            $computed = (int) VehicleMovement::where('zone_id', $zone->id)->sum('delta');

            if ($computed !== (int) $zone->current_count) {
                $diffs[] = ['zone' => $zone->name, 'stored' => (int) $zone->current_count, 'computed' => $computed];
                if ($fix) {
                    $zone->update(['current_count' => $computed]);
                }
            }
        }

        return $diffs;
    }

    private function guardEntry(?Vehicle $vehicle, ParkingZone $zone, bool $force): void
    {
        if (!$vehicle || $force) {
            return;
        }
        if ($vehicle->note_level === 'deny') {
            throw new OccupancyException('على المركبة ملاحظة «ممنوع».', true);
        }
        if ($vehicle->isExpired()) {
            throw new OccupancyException('انتهت صلاحية تصريح المركبة.', true);
        }
        if ($vehicle->is_inside && (int) $vehicle->current_zone_id === (int) $zone->id) {
            throw new OccupancyException('المركبة مسجّلة داخل هذه المنطقة مسبقاً.', true);
        }
    }

    private function apply(
        ParkingZone $zone,
        string $type,
        int $delta,
        ?Vehicle $vehicle,
        ?User $by,
        ?string $uuid,
        ?string $notes,
    ): VehicleMovement {
        $zone = ParkingZone::whereKey($zone->id)->lockForUpdate()->firstOrFail();
        $new = (int) $zone->current_count + $delta;

        if ($new < 0) {
            if (!$vehicle) {
                throw new OccupancyException('عدّاد المنطقة صفر، لا يمكن تسجيل خروج.');
            }
            $new = 0; // مركبة معروفة تخرج والعدّاد غير متزامن: لا ننزل تحت الصفر
        }

        $zone->update(['current_count' => $new]);

        return VehicleMovement::create([
            'zone_id'       => $zone->id,
            'vehicle_id'    => $vehicle?->id,
            'movement_type' => $type,
            'delta'         => $delta,
            'recorded_by'   => $by?->id,
            'recorded_at'   => now(),
            'notes'         => $notes,
            'client_uuid'   => $uuid,
        ]);
    }
}

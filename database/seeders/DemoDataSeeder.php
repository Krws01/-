<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventMember;
use App\Models\EventRating;
use App\Models\Incident;
use App\Models\IncidentComment;
use App\Models\ParkingZone;
use App\Models\Shift;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMovement;
use App\Support\PlateNormalizer;
use Database\Seeders\Support\DemoDataGenerator;
use DateTimeImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * بيانات عرض كبيرة: 60 عضواً + 10 فعاليات سابقة (تقييمات وحضور) + فعالية قادمة (مسودة)
 * + فعالية نشطة (مناطق، مركبات، إشغال، بلاغات، ورديات).
 *
 *   php artisan db:seed --class=DemoDataSeeder     # للتجربة والعرض فقط
 *   php artisan demo:purge                          # يحذف كل بيانات العرض
 *
 * علامات التمييز: أعضاء بريدهم @demo.invalid، فعاليات اسمها ينتهي بـ (تجريبي)، سائقون بـ (تجريبي).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('بيانات العرض لا تُحمَّل في الإنتاج.');

            return;
        }

        $seedPassword = (string) env('SEED_PASSWORD', '');
        if (strlen($seedPassword) < 16 || strlen($seedPassword) > 72) {
            $this->command?->error('عرّف SEED_PASSWORD محلياً بطول 16 إلى 72 بايت قبل تحميل بيانات العرض.');

            return;
        }

        if (User::where('email', 'like', '%@demo.invalid')->exists()) {
            $this->command?->warn('بيانات العرض موجودة مسبقاً. شغّل: php artisan demo:purge ثم أعد المحاولة.');

            return;
        }

        $data = (new DemoDataGenerator())->generate(new DateTimeImmutable('now'));

        $phones = array_column($data['members'], 'phone');
        if (User::whereIn('phone', $phones)->exists()) {
            $this->command?->error('بعض أرقام العرض (0530xxxxxx) مستخدمة لمستخدمين حقيقيين. لم يُنفَّذ شيء.');

            return;
        }

        $plates = array_map(fn ($v) => PlateNormalizer::normalize($v['plate']), $data['active']['vehicles']);
        if (Vehicle::whereIn('plate_normalized', $plates)->exists()) {
            $this->command?->error('إحدى لوحات العرض تتعارض مع مركبة مسجّلة. لم يُنفَّذ شيء.');

            return;
        }

        $hash = Hash::make($seedPassword);
        $counts = [];

        DB::transaction(function () use ($data, $hash, &$counts) {
            $users = $this->members($data['members'], $hash);
            $counts['members'] = count($users);

            $counts['past_events'] = 0;
            foreach ($data['past_events'] as $ev) {
                $this->event($ev, $users);
                $counts['past_events']++;
            }

            $this->event($data['draft_event'], $users);

            Event::where('status', 'active')->update(['status' => 'closed']);
            $counts['active'] = $this->activeEvent($data['active'], $users);
        });

        $this->command?->info('تم تحميل بيانات العرض:');
        foreach ($counts as $k => $v) {
            $this->command?->line('  ' . $k . ': ' . (is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v));
        }
        $this->command?->line('  كلمة مرور الأعضاء من SEED_PASSWORD المحلي. لم تُكتب كلمة المرور في السجل.');
    }

    /** @return array<int, int> key => user id */
    private function members(array $members, string $hash): array
    {
        $ids = [];

        foreach ($members as $m) {
            $user = User::create([
                'name'                 => $m['name'],
                'email'                => 'demo' . $m['key'] . '@demo.invalid',
                'phone'                => $m['phone'],
                'role'                 => $m['role'],
                'password'             => $hash,
                'is_active'            => $m['is_active'],
                'national_id'          => $m['national_id'],
                'birth_date'           => $m['birth_date'],
                'city'                 => $m['city'],
                'emergency_name'       => $m['emergency_name'],
                'emergency_phone'      => $m['emergency_phone'],
                'experience_years'     => $m['years'],
                'skills'               => $m['skills'],
                'bio'                  => $m['bio'],
                'profile_completed_at' => now(),
            ]);

            foreach ($m['experiences'] as $e) {
                $user->experiences()->create($e);
            }

            $ids[$m['key']] = $user->id;
        }

        return $ids;
    }

    /** فعالية + عضويات + تقييمات + ورديات (للسابقة والمسودة). */
    private function event(array $ev, array $users): Event
    {
        $event = $this->createEvent($ev);
        $this->attachTeam($event, $ev, $users, null);

        return $event;
    }

    private function createEvent(array $ev): Event
    {
        return Event::create([
            'name'             => $ev['name'],
            'location'         => $ev['location'],
            'start_date'       => $ev['start'],
            'end_date'         => $ev['end'],
            'status'           => $ev['status'],
            'description'      => $ev['description'],
            'accepts_requests' => $ev['accepts_requests'],
        ]);
    }

    /** العضويات والتقييمات والورديات لفعالية موجودة. */
    private function attachTeam(Event $event, array $ev, array $users, ?array $zoneIds): void
    {
        foreach ($ev['memberships'] as $m) {
            (new EventMember())->forceFill([
                'event_id'   => $event->id,
                'user_id'    => $users[$m['member']],
                'origin'     => $m['origin'],
                'status'     => $m['status'],
                'note'       => $m['note'],
                'decided_at' => $m['status'] === 'pending' ? null : $m['at'],
                'created_at' => $m['at'],
                'updated_at' => $m['at'],
            ])->save();
        }

        foreach ($ev['ratings'] ?? [] as $r) {
            (new EventRating())->forceFill([
                'event_id'   => $event->id,
                'user_id'    => $users[$r['member']],
                'rated_by'   => $users[$r['rater']],
                'score'      => $r['score'],
                'comment'    => $r['comment'],
                'created_at' => $r['at'],
                'updated_at' => $r['at'],
            ])->save();
        }

        foreach ($ev['shifts'] ?? [] as $s) {
            Shift::create([
                'event_id'          => $event->id,
                'user_id'           => $users[$s['member']],
                'phase'             => $s['phase'],
                'zone_id'           => $zoneIds[$s['zone']] ?? null,
                'starts_at'         => $s['start'],
                'ends_at'           => $s['end'],
                'check_in_at'       => $s['check_in'],
                'check_in_geo'      => $s['geo'],
                'check_out_at'      => $s['check_out'],
                'check_out_geo'     => $s['check_out'] ? $s['geo'] : null,
                'attendance_status' => $s['status'],
                'note'              => $s['note'],
            ]);
        }
    }

    /** الفعالية النشطة: مناطق ← فريق وورديات ← مركبات وحركات ← بلاغات. */
    private function activeEvent(array $ev, array $users): array
    {
        // 1) الفعالية والمناطق أولاً (الورديات تحتاج معرّفات المناطق)
        $event = $this->createEvent($ev);

        $zoneIds = [];
        foreach ($ev['zones'] as $z) {
            $zone = ParkingZone::create(Arr::only($z, ['code', 'name', 'zone_type', 'capacity', 'alert_threshold', 'sort_order', 'lat', 'lng', 'radius_m'])
                + ['event_id' => $event->id, 'current_count' => 0]);
            $zoneIds[$z['code']] = $zone->id;
        }

        // 2) العضويات والتقييمات والورديات
        $this->attachTeam($event, $ev, $users, $zoneIds);

        // 3) المركبات
        $vehicleIds = [];
        foreach ($ev['vehicles'] as $i => $v) {
            $vehicle = Vehicle::create([
                'plate_number'    => $v['plate'],
                'vehicle_type'    => $v['type'],
                'driver_name'     => $v['driver_name'] . ' (تجريبي)',
                'driver_phone'    => $v['driver_phone'],
                'organization'    => $v['organization'],
                'permit_category' => $v['category'],
                'special_notes'   => $v['note'],
                'note_level'      => $v['note_level'],
                'valid_until'     => $v['valid_until'],
            ]);
            $vehicleIds[$i] = $vehicle->id;
        }

        // 4) الحركات ثم العدّادات من مجموع الحركات (تتطابق مع zones:reconcile)
        foreach ($ev['movements'] as $m) {
            (new VehicleMovement())->forceFill([
                'zone_id'       => $zoneIds[$m['zone']],
                'vehicle_id'    => $m['vehicle'] !== null ? $vehicleIds[$m['vehicle']] : null,
                'movement_type' => $m['type'],
                'delta'         => $m['delta'],
                'recorded_by'   => $m['by'] ? $users[$m['by']] : null,
                'recorded_at'   => $m['at'],
                'notes'         => $m['notes'],
                'created_at'    => $m['at'],
                'updated_at'    => $m['at'],
            ])->save();
        }
        foreach ($zoneIds as $code => $id) {
            ParkingZone::whereKey($id)->update(['current_count' => (int) VehicleMovement::where('zone_id', $id)->sum('delta')]);
        }
        foreach ($ev['vehicles'] as $i => $v) {
            if ($v['inside_zone'] !== null) {
                Vehicle::whereKey($vehicleIds[$i])->update(['is_inside' => true, 'current_zone_id' => $zoneIds[$v['inside_zone']]]);
            }
        }

        // 5) البلاغات وسجلها الزمني
        foreach ($ev['incidents'] as $inc) {
            $vehicle = $inc['vehicle'] !== null ? $ev['vehicles'][$inc['vehicle']] : null;
            $plate = $vehicle['plate'] ?? $inc['plate'];
            $last = end($inc['timeline'])['at'];

            $incident = (new Incident())->forceFill([
                'event_id'          => $event->id,
                'vehicle_id'        => $inc['vehicle'] !== null ? $vehicleIds[$inc['vehicle']] : null,
                'plate_snapshot'    => $plate,
                'plate_normalized'  => $plate ? PlateNormalizer::normalize($plate) : null,
                'zone_id'           => $zoneIds[$inc['zone']],
                'incident_type'     => $inc['type'],
                'description'       => $inc['description'],
                'lat'               => $inc['lat'],
                'lng'               => $inc['lng'],
                'location_accuracy' => $inc['accuracy'],
                'status'            => $inc['status'],
                'resolution'        => $inc['resolution'],
                'reported_by'       => $users[$inc['reporter']],
                'handled_by'        => $inc['handled_by'] ? $users[$inc['handled_by']] : null,
                'closed_at'         => $inc['closed_at'],
                'created_at'        => $inc['created'],
                'updated_at'        => $last,
            ]);
            $incident->save();

            foreach ($inc['timeline'] as $t) {
                (new IncidentComment())->forceFill([
                    'incident_id' => $incident->id,
                    'user_id'     => $t['by'] ? $users[$t['by']] : null,
                    'type'        => $t['type'],
                    'body'        => $t['body'],
                    'created_at'  => $t['at'],
                    'updated_at'  => $t['at'],
                ])->save();
            }
        }

        return [
            'zones'     => count($zoneIds),
            'team'      => collect($ev['memberships'])->where('status', 'accepted')->count(),
            'shifts'    => count($ev['shifts']),
            'vehicles'  => count($vehicleIds),
            'movements' => count($ev['movements']),
            'incidents' => count($ev['incidents']),
        ];
    }
}

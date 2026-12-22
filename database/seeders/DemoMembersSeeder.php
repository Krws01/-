<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventMember;
use App\Models\EventRating;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * بيانات عرض تجريبية للعميل: أعضاء بملفات مكتملة + فعاليتان سابقتان مع تقييمات وحضور.
 * التشغيل: php artisan db:seed --class=DemoMembersSeeder
 * (الأسماء والأرقام وهمية، احذفها قبل الاستخدام الفعلي)
 */
class DemoMembersSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('بيانات الأعضاء التجريبية لا تُحمَّل في الإنتاج.');

            return;
        }

        $password = (string) env('SEED_PASSWORD', '');
        if (strlen($password) < 16 || strlen($password) > 72) {
            $this->command?->error('عرّف SEED_PASSWORD محلياً بطول 16 إلى 72 بايت قبل تحميل بيانات العرض.');

            return;
        }

        $people = [
            ['سلطان العتيبي',  'supervisor', 'الرياض', 9, ['supervision', 'parking', 'vip'],            [['LEAP', 2024, 'مشرف مواقف'], ['موسم الرياض', 2023, 'مشرف بوابات']], 5, 5],
            ['خالد الدوسري',   'supervisor', 'الرياض', 7, ['supervision', 'traffic_control'],             [['معرض الرياض للكتاب', 2023, 'مشرف حركة']],                          4, 5],
            ['فهد القحطاني',   'gate',       'الرياض', 5, ['gate', 'crowd'],                              [['LEAP', 2025, 'مسؤول بوابة'], ['جيتكس', 2022, 'منظم']],            4, null],
            ['ماجد الشهري',    'gate',       'الخبر',  3, ['gate', 'first_aid'],                          [['معرض الشرقية', 2024, 'بوابة']],                                     3, 4],
            ['عبدالله الحربي', 'marshal',    'جدة',    2, ['traffic_control', 'parking'],                 [['فورمولا إي', 2024, 'منظم حركة']],                                   null, 4],
            ['نواف المطيري',   'marshal',    'الرياض', 1, ['traffic_control'],                            [],                                                                    3, 3],
            ['ياسر الزهراني',  'marshal',    'الرياض', 4, ['loading_bay', 'traffic_control'],             [['LEAP', 2023, 'تحميل وتنزيل'], ['معرض الأغذية', 2022, 'تحميل']],     5, 4],
            ['تركي السبيعي',   'supervisor', 'الدمام', 11, ['supervision', 'camera_ops', 'crowd'],        [['موسم الرياض', 2022, 'مراقب كاميرات'], ['LEAP', 2024, 'غرفة عمليات']], 4, 5],
            ['بندر العنزي',    'gate',       'الرياض', 0, ['gate'],                                       [],                                                                    null, null],
            ['راشد الغامدي',   'marshal',    'الرياض', 6, ['parking', 'vip', 'traffic_control'],          [['معرض السيارات', 2024, 'مواقف VIP']],                                2, 3],
        ];

        $events = [
            Event::firstOrCreate(['name' => 'معرض الرياض للتقنية (تجريبي)'], ['location' => 'الرياض', 'status' => 'closed', 'start_date' => now()->subMonths(3)->toDateString(), 'end_date' => now()->subMonths(3)->addDays(3)->toDateString()]),
            Event::firstOrCreate(['name' => 'حفل موسم الرياض (تجريبي)'],      ['location' => 'الرياض', 'status' => 'closed', 'start_date' => now()->subMonth()->toDateString(),   'end_date' => now()->subMonth()->addDays(1)->toDateString()]),
        ];

        foreach ($people as $i => [$name, $role, $city, $years, $skills, $experiences, $score1, $score2]) {
            $n = $i + 1;

            $user = User::firstOrCreate(['phone' => sprintf('05100000%02d', $n)], [
                'name'                 => $name,
                'role'                 => $role,
                'password'             => $password,
                'national_id'          => '1' . str_pad((string) (1000 + $n), 9, '0', STR_PAD_LEFT),
                'birth_date'           => now()->subYears(24 + $n)->toDateString(),
                'city'                 => $city,
                'emergency_name'       => 'قريب ' . $name,
                'emergency_phone'      => sprintf('05200000%02d', $n),
                'experience_years'     => $years,
                'skills'               => $skills,
                'profile_completed_at' => now(),
            ]);

            if ($user->wasRecentlyCreated) {
                foreach ($experiences as [$exhibition, $year, $jobRole]) {
                    $user->experiences()->create(['exhibition_name' => $exhibition, 'year' => $year, 'role' => $jobRole]);
                }
            }

            foreach ([$score1, $score2] as $k => $score) {
                if ($score === null) {
                    continue;
                }
                $event = $events[$k];

                EventMember::firstOrCreate(['event_id' => $event->id, 'user_id' => $user->id], [
                    'origin' => 'invited', 'status' => 'accepted', 'decided_at' => now()->subMonths(2),
                ]);

                EventRating::firstOrCreate(['event_id' => $event->id, 'user_id' => $user->id], ['score' => $score, 'comment' => 'تقييم تجريبي']);

                $start = $event->start_date->copy()->setTime(16, 0);
                $status = ($n % 7 === 0) ? 'absent' : (($n % 5 === 0) ? 'late' : 'present');

                Shift::firstOrCreate(['event_id' => $event->id, 'user_id' => $user->id, 'starts_at' => $start], [
                    'phase'             => 'live_day',
                    'ends_at'           => $start->copy()->setTime(23, 0),
                    'attendance_status' => $status,
                    'check_in_at'       => $status === 'absent' ? null : $start->copy()->addMinutes($status === 'late' ? 40 : 5),
                    'check_in_geo'      => $status === 'absent' ? null : 'ok',
                ]);
            }
        }
    }
}

<?php

namespace Database\Seeders\Support;

use App\Support\PlateNormalizer;
use DateTimeImmutable;

/**
 * يولّد بيانات عرض كبيرة ومتسقة كمصفوفات صرفة (بدون قاعدة بيانات)، ثم يحفظها DemoDataSeeder.
 * حتمي: نفس البذرة تعطي نفس البيانات. أسماء الفعاليات التجريبية تنتهي بـ «(تجريبي)».
 */
final class DemoDataGenerator
{
    private const MALE = ['محمد', 'أحمد', 'عبدالله', 'خالد', 'سلطان', 'فهد', 'ماجد', 'سعد', 'ناصر', 'نواف', 'تركي', 'بندر', 'ياسر', 'راشد', 'فيصل',
        'سعود', 'عبدالعزيز', 'عبدالرحمن', 'إبراهيم', 'يوسف', 'عمر', 'علي', 'حسن', 'صالح', 'مشعل', 'مطلق', 'منصور', 'حمد', 'زياد', 'طلال',
        'وليد', 'هاني', 'رائد', 'بدر', 'مازن', 'أنس', 'عادل', 'جمال', 'سامي', 'ثامر'];
    private const FEMALE = ['نورة', 'سارة', 'ريم', 'لمى', 'هند', 'الجوهرة', 'منيرة', 'أمل'];
    private const FAMILY = ['العتيبي', 'الدوسري', 'القحطاني', 'الشهري', 'الحربي', 'المطيري', 'الزهراني', 'السبيعي', 'العنزي', 'الغامدي', 'الشمري',
        'العسيري', 'الأحمري', 'البقمي', 'الرشيدي', 'السلمي', 'الجهني', 'الشريف', 'الصاعدي', 'المالكي', 'اليامي', 'الحازمي', 'البلوي',
        'الخالدي', 'التميمي', 'الخثعمي', 'العمري', 'الأنصاري', 'الثقفي', 'المري'];

    private const CITIES = ['الرياض' => 0.70, 'جدة' => 0.07, 'الدمام' => 0.06, 'الخبر' => 0.04, 'مكة المكرمة' => 0.03, 'المدينة المنورة' => 0.03, 'الطائف' => 0.02, 'بريدة' => 0.03, 'أبها' => 0.02];

    private const SKILL_POOL = [
        'supervisor' => ['supervision', 'traffic_control', 'parking', 'vip', 'crowd', 'camera_ops'],
        'gate'       => ['gate', 'crowd', 'vip', 'first_aid', 'traffic_control'],
        'marshal'    => ['traffic_control', 'parking', 'loading_bay', 'crowd', 'first_aid', 'gate'],
    ];

    private const EXHIBITIONS = ['LEAP', 'جيتكس', 'معرض الرياض الدولي للكتاب', 'موسم الرياض', 'فورمولا إي', 'معرض الأغذية السعودي', 'معرض الدفاع العالمي',
        'معرض الرياض للسيارات', 'منتدى مبادرة مستقبل الاستثمار', 'معرض الحج والعمرة', 'Big 5 للإنشاءات', 'معرض الصناعة', 'حفلات الدرعية', 'معرض الطيران'];
    private const JOBS = [
        'supervisor' => ['مشرف مواقف', 'مشرف بوابات', 'مشرف حركة', 'مراقب غرفة عمليات'],
        'gate'       => ['مسؤول بوابة', 'منسق دخول الموردين', 'مراجع تصاريح'],
        'marshal'    => ['منظم حركة', 'منظم مواقف', 'تحميل وتنزيل', 'إرشاد زوار'],
    ];
    private const ORGANIZERS = ['شركة إكسبو للتنظيم', 'مؤسسة الفعاليات المتقدمة', 'شركة المسار للتشغيل', null, null];

    private const PAST_EVENTS = [
        ['معرض الرياض الدولي للكتاب 2025 (تجريبي)', '2025-10-16', 4],
        ['موسم الرياض – حفل الافتتاح (تجريبي)',     '2025-10-30', 2],
        ['منتدى الأعمال السنوي (تجريبي)',            '2025-11-20', 3],
        ['حفل رأس السنة – الرياض (تجريبي)',          '2025-12-31', 2],
        ['فورمولا إي – الدرعية (تجريبي)',            '2026-01-24', 3],
        ['LEAP 2026 (تجريبي)',                        '2026-02-08', 4],
        ['معرض الأغذية السعودي (تجريبي)',            '2026-03-12', 4],
        ['معرض الرياض للسيارات (تجريبي)',            '2026-06-04', 4],
        ['معرض الدفاع العالمي (تجريبي)',             '2026-09-17', 3],
        ['معرض الرياض للإنشاءات (تجريبي)',           '2026-11-12', 4],
    ];

    private const PLATE_LETTERS = ['ا', 'ب', 'ح', 'د', 'ر', 'س', 'ص', 'ط', 'ع', 'ق', 'ك', 'ل', 'م', 'ن', 'هـ', 'و', 'ى'];
    private const ORGS = ['شركة معدات الصوت', 'مؤسسة النقل السريع', 'شركة الإضاءة المتقدمة', 'مؤسسة المنصات والمسارح', 'شركة الضيافة المتكاملة',
        'مؤسسة الأمن والسلامة', 'شركة اللوجستيات الذكية', 'مؤسسة الديكور والتجهيز', 'شركة الأغذية والمشروبات', 'مؤسسة الشاشات الرقمية'];

    private const POS = ['التزام ممتاز وسرعة في التعامل مع الزحام', 'قيادة جيدة للفريق وتواصل واضح', 'منضبط ويُعتمد عليه في الأوقات الحرجة',
        'أداء متميز في منطقة التحميل', 'تعامل راقٍ مع الضيوف وفرق الموردين'];
    private const MID = ['أداء جيد ويحتاج لمزيد من المبادرة', 'ملتزم بالتعليمات مع تأخر بسيط في بعض الورديات'];
    private const LOW = ['تأخر متكرر وضعف في المتابعة', 'يحتاج إلى تدريب على بروتوكولات البوابات'];

    private const INCIDENT_TEXT = [
        'wrong_parking'       => ['سيارة متوقفة أمام مدخل المنطقة وتعيق الحركة', 'وقوف مزدوج يغلق المسار', 'مركبة في مسار الطوارئ'],
        'loading_obstruction' => ['شاحنة تعيق مدخل منطقة التحميل', 'تكدس شاحنات أمام منطقة التحميل'],
        'overstay'            => ['تجاوز مدة التفريغ المسموحة (30 دقيقة)', 'مركبة لم تغادر بعد انتهاء التصريح'],
        'traffic_issue'       => ['عطل في شاحنة يغلق المسار الأيمن', 'تكدس مروري عند البوابة الرئيسية'],
    ];

    public function __construct(private int $seed = 20261218)
    {
    }

    /** @return array<string, mixed> */
    public function generate(DateTimeImmutable $now): array
    {
        mt_srand($this->seed);

        $members = $this->makeMembers();

        return [
            'members'     => $members,
            'past_events' => $this->makePastEvents($members),
            'draft_event' => $this->makeDraftEvent($members, $now),
            'active'      => $this->makeActiveEvent($members, $now),
        ];
    }

    // ------------------------------------------------------------------ members

    private function makeMembers(): array
    {
        $plan = array_merge(array_fill(0, 8, 'supervisor'), array_fill(0, 14, 'gate'), array_fill(0, 38, 'marshal'));
        $used = [];
        $out = [];

        foreach ($plan as $i => $role) {
            $n = $i + 1;
            do {
                $first = $this->chance(0.1) ? $this->pick(self::FEMALE) : $this->pick(self::MALE);
                $name = $first . ' ' . $this->pick(self::FAMILY);
            } while (isset($used[$name]));
            $used[$name] = true;

            $isNew = $role !== 'supervisor' && $this->chance(0.14);
            $years = match ($role) {
                'supervisor' => $this->between(6, 14),
                'gate'       => $this->between(3, 9),
                default      => $this->between(0, 7),
            };
            if ($isNew) {
                $years = min($years, 2);
            }

            $skills = array_slice($this->shuffle(self::SKILL_POOL[$role]), 0, $this->between(1, 4));

            $experiences = [];
            $count = $isNew ? $this->between(0, 1) : min(6, intdiv($years, 2) + $this->between(0, 2));
            for ($k = 0; $k < $count; $k++) {
                $experiences[] = [
                    'exhibition_name' => $this->pick(self::EXHIBITIONS),
                    'year'            => $this->between(max(2018, 2026 - $years), 2026),
                    'role'            => $this->pick(self::JOBS[$role]),
                    'company'         => $this->pick(self::ORGANIZERS),
                ];
            }

            $meanQ = ['supervisor' => 4.2, 'gate' => 3.8, 'marshal' => 3.5][$role];

            $out[] = [
                'key'            => $n,
                'name'           => $name,
                'phone'          => '0530' . sprintf('%06d', $n),
                'role'           => $role,
                'city'           => $this->pickWeighted(self::CITIES),
                'national_id'    => '1' . sprintf('%09d', 700000000 + $n),
                'birth_date'     => sprintf('%d-%02d-%02d', 2026 - $this->between(20, 48), $this->between(1, 12), $this->between(1, 28)),
                'emergency_name' => $this->pick(self::MALE) . ' ' . $this->pick(self::FAMILY),
                'emergency_phone'=> '0520' . sprintf('%06d', $n),
                'years'          => $years,
                'skills'         => $skills,
                'bio'            => $this->chance(0.7) ? "خبرة {$years} سنوات في تنظيم الفعاليات والمعارض" . ($skills ? '، متخصص في ' . self::skillLabel($skills[0]) : '') . '.' : null,
                'experiences'    => $experiences,
                'is_active'      => !in_array($n, [33, 47], true),
                'since'          => $isNew ? 99 : ($role === 'supervisor' ? $this->between(0, 3) : $this->between(0, 6)),
                'quality'        => max(2.0, min(5.0, $this->gauss($meanQ, 0.55))),
                'reliability'    => 1.0 - ($this->r() ** 2) * 0.28,
            ];
        }

        return $out;
    }

    private static function skillLabel(string $key): string
    {
        return ['traffic_control' => 'تنظيم الحركة', 'gate' => 'إدارة البوابات', 'parking' => 'إدارة المواقف', 'loading_bay' => 'التحميل والتنزيل',
            'camera_ops' => 'مراقبة الكاميرات', 'vip' => 'ضيوف VIP', 'crowd' => 'إدارة الحشود', 'first_aid' => 'الإسعافات الأولية',
            'supervision' => 'الإشراف الميداني'][$key] ?? $key;
    }

    // ------------------------------------------------------------------ past events

    private function makePastEvents(array $members): array
    {
        $events = [];
        $supervisors = array_values(array_filter($members, fn ($m) => $m['role'] === 'supervisor' && $m['is_active']));

        foreach (self::PAST_EVENTS as $ei => [$name, $startStr, $days]) {
            $start = new DateTimeImmutable($startStr . ' 00:00:00');
            $end = $start->modify('+' . ($days - 1) . ' days');

            $team = [];
            foreach ($members as $m) {
                if (!$m['is_active'] || $m['since'] > $ei) {
                    continue;
                }
                if ($this->chance($m['role'] === 'supervisor' ? 0.78 : 0.58)) {
                    $team[] = $m;
                }
            }
            $teamKeys = array_column($team, 'key');

            $memberships = [];
            $ratings = [];
            $shifts = [];

            foreach ($team as $m) {
                $memberships[] = [
                    'member' => $m['key'], 'origin' => $this->chance(0.55) ? 'invited' : 'requested', 'status' => 'accepted',
                    'note' => null, 'at' => $start->modify('-' . $this->between(7, 25) . ' days'),
                ];

                $sched = [];
                if ($this->chance(0.5)) {
                    $d = $start->modify('-1 day');
                    $sched[] = ['build_up', $d->setTime(8, 0), $d->setTime(16, 0)];
                }
                for ($d = 0; $d < $days; $d++) {
                    $day = $start->modify("+{$d} days");
                    $sched[] = ['live_day', $day->setTime(14, 0), $day->setTime(23, 0)];
                }
                if ($this->chance(0.5)) {
                    $d = $end->modify('+1 day');
                    $sched[] = ['final_day', $d->setTime(8, 0), $d->setTime(16, 0)];
                }

                $absent = 0;
                foreach ($sched as [$phase, $s, $e]) {
                    $o = $this->outcome($m['reliability'], $s, $e);
                    $absent += $o['status'] === 'absent' ? 1 : 0;
                    $shifts[] = ['member' => $m['key'], 'phase' => $phase, 'zone' => null, 'start' => $s, 'end' => $e,
                        'status' => $o['status'], 'check_in' => $o['check_in'], 'check_out' => $o['check_out'],
                        'geo' => $o['check_in'] ? 'not_configured' : null, 'note' => $o['status'] === 'excused' ? 'عذر مرضي (تجريبي)' : null];
                }

                if ($this->chance(0.88)) {
                    $score = (int) max(1, min(5, round($m['quality'] + ($this->r() - 0.5) * 1.6 - ($absent > 0 ? 0.4 : 0))));
                    $teamSup = array_values(array_filter($supervisors, fn ($s) => in_array($s['key'], $teamKeys, true) && $s['key'] !== $m['key']));
                    $rater = $this->pick($teamSup ?: array_values(array_filter($supervisors, fn ($s) => $s['key'] !== $m['key'])));
                    $ratings[] = [
                        'member' => $m['key'], 'score' => $score, 'rater' => $rater['key'],
                        'comment' => $this->chance(0.6) ? $this->pick($score >= 4 ? self::POS : ($score === 3 ? self::MID : self::LOW)) : null,
                        'at' => $end->modify('+' . $this->between(1, 3) . ' days')->setTime(10, 0),
                    ];
                }
            }

            // رفض واعتذار من غير المشاركين
            $others = array_values(array_filter($members, fn ($m) => $m['is_active'] && $m['since'] <= $ei && !in_array($m['key'], $teamKeys, true)));
            $others = $this->shuffle($others);
            foreach (array_slice($others, 0, 3) as $m) {
                $memberships[] = ['member' => $m['key'], 'origin' => 'requested', 'status' => 'rejected', 'note' => 'العدد مكتمل', 'at' => $start->modify('-10 days')];
            }
            foreach (array_slice($others, 3, 2) as $m) {
                $memberships[] = ['member' => $m['key'], 'origin' => 'invited', 'status' => 'rejected', 'note' => 'اعتذار: ظرف شخصي', 'at' => $start->modify('-12 days')];
            }

            $events[] = [
                'name' => $name, 'location' => 'الرياض', 'start' => $start, 'end' => $end, 'status' => 'closed',
                'description' => 'فعالية سابقة (بيانات تجريبية).', 'accepts_requests' => false,
                'memberships' => $memberships, 'ratings' => $ratings, 'shifts' => $shifts,
            ];
        }

        return $events;
    }

    /** نتيجة وردية منتهية حسب موثوقية العضو. */
    private function outcome(float $rel, DateTimeImmutable $s, DateTimeImmutable $e): array
    {
        $pAbs = (1 - $rel) * 0.8 + 0.01;
        $pLate = 0.08 + (1 - $rel) * 0.3;
        $x = $this->r();

        if ($x < $pAbs) {
            return ['status' => 'absent', 'check_in' => null, 'check_out' => null];
        }
        if ($x < $pAbs + 0.02) {
            return ['status' => 'excused', 'check_in' => null, 'check_out' => null];
        }

        $late = $x < $pAbs + 0.02 + $pLate;
        $in = $late ? $s->modify('+' . $this->between(16, 70) . ' minutes') : $s->modify($this->between(-25, 12) . ' minutes');
        $out = $this->chance(0.92) ? $e->modify($this->between(-10, 25) . ' minutes') : null;

        return ['status' => $late ? 'late' : 'present', 'check_in' => $in, 'check_out' => $out];
    }

    // ------------------------------------------------------------------ draft event (للتجربة: دعوات وطلبات معلّقة)

    private function makeDraftEvent(array $members, DateTimeImmutable $now): array
    {
        $pool = $this->shuffle(array_values(array_filter($members, fn ($m) => $m['is_active'])));
        $take = function (int $n) use (&$pool) {
            return array_splice($pool, 0, $n);
        };
        $at = $now->modify('-2 days');
        $memberships = [];

        foreach ($take(10) as $m) {
            $memberships[] = ['member' => $m['key'], 'origin' => 'invited', 'status' => 'accepted', 'note' => null, 'at' => $at];
        }
        foreach ($take(12) as $m) {
            $memberships[] = ['member' => $m['key'], 'origin' => 'invited', 'status' => 'pending', 'note' => null, 'at' => $now->modify('-1 day')];
        }
        $notes = ['لدي خبرة في المعارض الكبرى وأرغب بالمشاركة', 'متاح طوال أيام الفعالية', 'عملت مع نفس الجهة المنظمة سابقاً'];
        foreach ($take(7) as $m) {
            $memberships[] = ['member' => $m['key'], 'origin' => 'requested', 'status' => 'pending', 'note' => $this->pick($notes), 'at' => $now->modify('-' . $this->between(1, 20) . ' hours')];
        }
        foreach ($take(3) as $m) {
            $memberships[] = ['member' => $m['key'], 'origin' => 'invited', 'status' => 'rejected', 'note' => 'اعتذار: ارتباط آخر', 'at' => $at];
        }
        foreach ($take(2) as $m) {
            $memberships[] = ['member' => $m['key'], 'origin' => 'requested', 'status' => 'withdrawn', 'note' => null, 'at' => $at];
        }

        return [
            'name' => 'معرض المستقبل 2027 (تجريبي)', 'location' => 'الرياض', 'status' => 'draft',
            'start' => new DateTimeImmutable('2027-02-10'), 'end' => new DateTimeImmutable('2027-02-13'),
            'description' => 'معرض قادم يحتاج فريق مواقف وبوابات وتحميل وتنزيل (بيانات تجريبية). يمكنك طلب الانضمام.',
            'accepts_requests' => true, 'memberships' => $memberships,
        ];
    }

    // ------------------------------------------------------------------ active event

    private function makeActiveEvent(array $members, DateTimeImmutable $now): array
    {
        $today = $now->setTime(0, 0);

        // المناطق (مع نطاق جغرافي حول نقطة افتراضية في الرياض)
        $baseLat = 24.8000;
        $baseLng = 46.6500;
        $zoneDefs = [
            ['VIP-A', 'موقف VIP - A',            'parking',     40,  0.85],
            ['VIS-B', 'مواقف الزوار - B',        'parking',     300, 0.62],
            ['VIS-C', 'مواقف الزوار - C',        'parking',     250, 0.35],
            ['STF-D', 'مواقف الموظفين - D',      'parking',     120, 0.90],
            ['LB-1',  'منطقة التحميل 1',          'loading_bay', 12,  1.00],
            ['LB-2',  'منطقة التحميل 2',          'loading_bay', 10,  0.50],
            ['EMG',   'موقف الطوارئ والإسعاف',    'parking',     8,   0.25],
        ];
        $zones = [];
        foreach ($zoneDefs as $i => [$code, $zname, $type, $cap, $fill]) {
            $zones[$code] = [
                'code' => $code, 'name' => $zname, 'zone_type' => $type, 'capacity' => $cap, 'alert_threshold' => 80, 'sort_order' => $i + 1,
                'lat' => round($baseLat + intdiv($i, 3) * 0.0012, 7), 'lng' => round($baseLng + ($i % 3) * 0.0012, 7), 'radius_m' => 150,
                'target' => (int) round($cap * $fill),
            ];
        }

        // الفريق: مشرفون + بوابات + منظمون
        $active = array_values(array_filter($members, fn ($m) => $m['is_active']));
        $by = fn (string $role) => $this->shuffle(array_values(array_filter($active, fn ($m) => $m['role'] === $role)));
        $team = array_merge(array_slice($by('supervisor'), 0, 6), array_slice($by('gate'), 0, 9), array_slice($by('marshal'), 0, 19));
        $teamKeys = array_column($team, 'key');
        $teamSup = array_values(array_filter($team, fn ($m) => $m['role'] === 'supervisor'));
        $teamOps = array_values(array_filter($team, fn ($m) => in_array($m['role'], ['supervisor', 'gate'], true)));

        $memberships = [];
        foreach ($team as $m) {
            $memberships[] = ['member' => $m['key'], 'origin' => $this->chance(0.5) ? 'invited' : 'requested', 'status' => 'accepted', 'note' => null, 'at' => $now->modify('-10 days')];
        }
        $rest = $this->shuffle(array_values(array_filter($active, fn ($m) => !in_array($m['key'], $teamKeys, true) && $m['since'] < 99)));
        foreach (array_slice($rest, 0, 3) as $m) {
            $memberships[] = ['member' => $m['key'], 'origin' => 'requested', 'status' => 'pending', 'note' => 'أرغب بالانضمام للفريق', 'at' => $now->modify('-3 hours')];
        }
        foreach (array_slice($rest, 3, 2) as $m) {
            $memberships[] = ['member' => $m['key'], 'origin' => 'invited', 'status' => 'pending', 'note' => null, 'at' => $now->modify('-5 hours')];
        }

        // الورديات: أمس (Build-up) + اليوم + غداً (Live Day)
        $slots = [[6, 14], [14, 22], [22, 30]];
        $zoneKeys = array_keys($zones);
        $shifts = [];
        foreach ([-1 => 'build_up', 0 => 'live_day', 1 => 'live_day'] as $offset => $phase) {
            $day = $today->modify(($offset >= 0 ? '+' : '') . $offset . ' days');
            foreach ($team as $m) {
                if (!$this->chance(0.85)) {
                    continue;
                }
                [$h1, $h2] = $this->pick($slots);
                $s = $day->modify("+{$h1} hours");
                $e = $day->modify("+{$h2} hours");
                $zone = $this->pick($zoneKeys);
                $shifts[] = ['member' => $m['key'], 'phase' => $phase, 'zone' => $zone, 'start' => $s, 'end' => $e] + $this->activeOutcome($m['reliability'], $s, $e, $now);
            }
        }

        // المركبات
        $vehicles = $this->makeVehicles($now);

        // الإشغال: مركبات داخل المناطق + جرد افتتاحي + حركات تاريخية
        [$movements, $vehicles] = $this->makeMovements($zones, $vehicles, $teamOps, $now);

        // البلاغات
        $incidents = $this->makeIncidents($zones, $vehicles, $team, $teamSup, $now);

        // بعض التقييمات للفعالية النشطة (لإظهار واجهة التعديل)
        $ratings = [];
        foreach (array_slice($team, 0, 8) as $m) {
            if (!$this->chance(0.9)) {
                continue;
            }
            $raters = array_values(array_filter($teamSup, fn ($s) => $s['key'] !== $m['key']));
            $ratings[] = ['member' => $m['key'], 'score' => (int) max(1, min(5, round($m['quality'] + ($this->r() - 0.5)))),
                'rater' => $this->pick($raters)['key'], 'comment' => null, 'at' => $now->modify('-3 hours')];
        }

        return [
            'name' => 'معرض الرياض الدولي (تجريبي)', 'location' => 'الرياض', 'status' => 'active',
            'start' => $today->modify('-1 day'), 'end' => $today->modify('+2 days'),
            'description' => 'الفعالية النشطة الحالية (بيانات تجريبية).', 'accepts_requests' => true,
            'zones' => array_values($zones), 'memberships' => $memberships, 'shifts' => $shifts, 'ratings' => $ratings,
            'vehicles' => $vehicles, 'movements' => $movements, 'incidents' => $incidents,
        ];
    }

    /** حالة وردية في الفعالية النشطة بحسب الوقت الحالي. */
    private function activeOutcome(float $rel, DateTimeImmutable $s, DateTimeImmutable $e, DateTimeImmutable $now): array
    {
        $none = ['status' => 'scheduled', 'check_in' => null, 'check_out' => null, 'geo' => null, 'note' => null];

        if ($s > $now) {
            return $none;
        }

        $geo = fn () => ($x = $this->r()) < 0.90 ? 'ok' : ($x < 0.94 ? 'outside' : 'no_location');

        if ($e <= $now) { // منتهية
            $o = $this->outcome($rel, $s, $e);

            return ['status' => $o['status'], 'check_in' => $o['check_in'], 'check_out' => $o['check_out'],
                'geo' => $o['check_in'] ? $geo() : null, 'note' => $o['status'] === 'excused' ? 'عذر مرضي (تجريبي)' : null];
        }

        // جارية
        if ($this->chance(0.72)) {
            return ['status' => 'present', 'check_in' => min($s->modify($this->between(-20, 10) . ' minutes'), $now->modify('-1 minute')), 'check_out' => null, 'geo' => $geo(), 'note' => null];
        }
        if ($this->chance(0.35) && $now > $s->modify('+16 minutes')) {
            return ['status' => 'late', 'check_in' => min($s->modify('+' . $this->between(16, 60) . ' minutes'), $now->modify('-1 minute')), 'check_out' => null, 'geo' => $geo(), 'note' => null];
        }

        return $none; // لم يسجّل بعد (يظهر «لم يسجّل الحضور» إن تجاوز السماحية)
    }

    // ------------------------------------------------------------------ vehicles / movements / incidents

    private function makeVehicles(DateTimeImmutable $now): array
    {
        $plan = array_merge(array_fill(0, 30, 'loading'), array_fill(0, 40, 'supplier'), array_fill(0, 14, 'vip'), array_fill(0, 6, 'emergency'));
        $usedPlates = [];
        $out = [];

        foreach ($plan as $i => $cat) {
            do {
                $letters = [$this->pick(self::PLATE_LETTERS), $this->pick(self::PLATE_LETTERS), $this->pick(self::PLATE_LETTERS)];
                $plate = implode(' ', $letters) . ' ' . $this->between(1000, 9999);
                $norm = PlateNormalizer::normalize($plate);
            } while (isset($usedPlates[$norm]));
            $usedPlates[$norm] = true;

            $type = match ($cat) {
                'loading'   => $this->pickWeighted(['truck' => 0.6, 'light_truck' => 0.25, 'equipment' => 0.15]),
                'supplier'  => $this->pickWeighted(['car' => 0.5, 'light_truck' => 0.3, 'bus' => 0.2]),
                'vip'       => $this->pickWeighted(['car' => 0.9, 'bus' => 0.1]),
                default     => $this->pickWeighted(['car' => 0.6, 'other' => 0.4]),
            };

            [$level, $note] = match ($cat) {
                'vip'       => $this->chance(0.6) ? ['allow', 'سيارة ' . $this->pick(['مدير المعرض', 'ضيف الشرف', 'مدير الفعالية', 'الراعي الرسمي']) . ' — يُسمح بالتجول بحرية داخل المسارات المحددة دون إيقاف.'] : ['info', null],
                'emergency' => ['allow', 'مركبة طوارئ — أولوية مرور مطلقة.'],
                'loading'   => $this->chance(0.45) ? ['warning', $this->pick(['شاحنة معدات صوت — مدة التفريغ القصوى 30 دقيقة في منطقة التحميل.', 'تصريح تفريغ صباحي فقط.', 'حمولة ثقيلة — يُوجَّه لمنطقة التحميل 1.'])] : ['info', null],
                default     => ['info', null],
            };

            $validUntil = $this->chance(0.7) ? $now->modify('+' . $this->between(1, 5) . ' days')->setTime(0, 0) : null;

            // حالات خاصة: ممنوع ×2 ومنتهية الصلاحية ×3 (من فئة المورد)
            if ($cat === 'supplier' && $i - 30 < 2) {
                [$level, $note] = ['deny', 'ممنوع الدخول — مخالفات متكررة في فعاليات سابقة.'];
            }
            if ($cat === 'supplier' && $i - 30 >= 2 && $i - 30 < 5) {
                $validUntil = $now->modify('-1 day')->setTime(0, 0);
            }

            $out[] = [
                'plate' => $plate, 'type' => $type, 'category' => $cat,
                'driver_name' => $this->pick(self::MALE) . ' ' . $this->pick(self::FAMILY),
                'driver_phone' => '0540' . sprintf('%06d', $i + 1),
                'organization' => match ($cat) { 'vip' => 'إدارة المعرض', 'emergency' => 'خدمات الطوارئ', default => $this->pick(self::ORGS) },
                'note_level' => $level, 'note' => $note, 'valid_until' => $validUntil,
                'inside_zone' => null,
                'blocked' => $level === 'deny' || ($validUntil !== null && $validUntil < $now),
            ];
        }

        return $out;
    }

    /** @return array{0: array, 1: array} */
    private function makeMovements(array $zones, array $vehicles, array $teamOps, DateTimeImmutable $now): array
    {
        $movements = [];
        $recorder = fn () => $this->pick($teamOps)['key'];

        // المركبات المسجّلة التي تُوضع داخل المناطق
        $pools = ['vip' => [], 'emergency' => [], 'loading' => [], 'supplier' => []];
        foreach ($vehicles as $idx => $v) {
            if (!$v['blocked']) {
                $pools[$v['category']][] = $idx;
            }
        }
        foreach ($pools as $k => $p) {
            $pools[$k] = $this->shuffle($p);
        }

        $placement = ['VIP-A' => ['vip', 10], 'EMG' => ['emergency', 2], 'LB-1' => ['loading', 12], 'LB-2' => ['loading', 5], 'VIS-B' => ['supplier', 6], 'STF-D' => ['supplier', 4]];
        $inside = array_fill_keys(array_keys($zones), 0);

        foreach ($placement as $zoneCode => [$cat, $n]) {
            for ($k = 0; $k < $n && $pools[$cat]; $k++) {
                $idx = array_pop($pools[$cat]);
                $vehicles[$idx]['inside_zone'] = $zoneCode;
                $inside[$zoneCode]++;
                $movements[] = ['zone' => $zoneCode, 'vehicle' => $idx, 'type' => 'entry', 'delta' => 1, 'by' => $recorder(),
                    'at' => $now->modify('-' . $this->between(10, 360) . ' minutes'), 'notes' => null];
            }
        }

        // زيارات منتهية اليوم (دخول ثم خروج) لمن بقي من المركبات
        foreach ($vehicles as $idx => $v) {
            if ($v['inside_zone'] !== null || $v['blocked'] || !$this->chance(0.5)) {
                continue;
            }
            $zoneCode = match ($v['category']) { 'vip' => 'VIP-A', 'emergency' => 'EMG', 'loading' => $this->pick(['LB-1', 'LB-2']), default => $this->pick(['VIS-B', 'STF-D']) };
            $in = $now->modify('-' . $this->between(400, 700) . ' minutes');
            $by = $recorder();
            $movements[] = ['zone' => $zoneCode, 'vehicle' => $idx, 'type' => 'entry', 'delta' => 1, 'by' => $by, 'at' => $in, 'notes' => null];
            $movements[] = ['zone' => $zoneCode, 'vehicle' => $idx, 'type' => 'exit', 'delta' => -1, 'by' => $by, 'at' => $in->modify('+' . $this->between(20, 90) . ' minutes'), 'notes' => null];
        }

        // جرد افتتاحي لباقي العدّاد (زوار بدون لوحات مسجّلة)
        foreach ($zones as $code => $z) {
            $rest = $z['target'] - $inside[$code];
            if ($rest !== 0) {
                $movements[] = ['zone' => $code, 'vehicle' => null, 'type' => 'adjust', 'delta' => $rest, 'by' => $recorder(), 'at' => $now->modify('-7 hours'), 'notes' => 'جرد افتتاحي (تجريبي)'];
            }
        }

        // عدّ سريع: أزواج دخول/خروج بدون لوحة (صافي صفر)
        $codes = array_keys($zones);
        for ($k = 0; $k < 25; $k++) {
            $code = $this->pick($codes);
            $in = $now->modify('-' . $this->between(30, 180) . ' minutes');
            $by = $recorder();
            $movements[] = ['zone' => $code, 'vehicle' => null, 'type' => 'entry', 'delta' => 1, 'by' => $by, 'at' => $in, 'notes' => null];
            $movements[] = ['zone' => $code, 'vehicle' => null, 'type' => 'exit', 'delta' => -1, 'by' => $by, 'at' => $in->modify('+' . $this->between(5, 40) . ' minutes'), 'notes' => null];
        }

        usort($movements, fn ($a, $b) => $a['at'] <=> $b['at']);

        return [$movements, $vehicles];
    }

    private function makeIncidents(array $zones, array $vehicles, array $team, array $teamSup, DateTimeImmutable $now): array
    {
        $statuses = array_merge(array_fill(0, 4, 'new'), array_fill(0, 4, 'in_progress'), array_fill(0, 10, 'closed'));
        $types = array_merge(array_fill(0, 8, 'wrong_parking'), array_fill(0, 5, 'loading_obstruction'), array_fill(0, 3, 'overstay'), array_fill(0, 2, 'traffic_issue'));
        $types = $this->shuffle($types);
        $zoneKeys = array_keys($zones);
        $resolutions = ['cleared', 'towed', 'driver_moved', 'no_violation'];
        $resLabels = ['cleared' => 'تم الإخلاء', 'towed' => 'تم السحب', 'driver_moved' => 'غادر السائق', 'no_violation' => 'لا توجد مخالفة'];
        $out = [];

        foreach ($statuses as $i => $status) {
            $type = $types[$i];
            $zoneCode = $this->pick($zoneKeys);
            $z = $zones[$zoneCode];

            $minutesAgo = match ($status) { 'new' => $this->between(5, 110), 'in_progress' => $this->between(30, 180), default => $this->between(120, 2800) };
            $created = $now->modify("-{$minutesAgo} minutes");

            $roll = $this->r();
            $vehicleIdx = null;
            $plate = null;
            if ($roll < 0.7) {
                $vehicleIdx = $this->between(0, count($vehicles) - 1);
                $plate = $vehicles[$vehicleIdx]['plate'];
            } elseif ($roll < 0.9) {
                $plate = $this->pick(self::PLATE_LETTERS) . ' ' . $this->pick(self::PLATE_LETTERS) . ' ' . $this->pick(self::PLATE_LETTERS) . ' ' . $this->between(1000, 9999);
            }

            $sup = $this->pick($teamSup);
            $timeline = [['by' => $this->pick($team)['key'], 'type' => 'status', 'body' => 'تم إنشاء البلاغ — الحالة: جديد', 'at' => $created]];
            $handledBy = null;
            $closedAt = null;
            $resolution = null;

            if ($status !== 'new') {
                $handledBy = $sup['key'];
                $t1 = $created->modify('+' . $this->between(3, 15) . ' minutes');
                $timeline[] = ['by' => $sup['key'], 'type' => 'status', 'body' => 'الحالة: قيد المعالجة — ' . $this->pick(['تم إرسال السطحة', 'تم إرسال المشرف للموقع', 'جارٍ التواصل مع السائق']), 'at' => $t1];
                if ($this->chance(0.4)) {
                    $timeline[] = ['by' => $sup['key'], 'type' => 'comment', 'body' => $this->pick(['السائق في الطريق', 'تم تنبيه المسؤول عن الجهة المنظمة', 'الموقع مزدحم، نحتاج دعماً إضافياً']), 'at' => $t1->modify('+5 minutes')];
                }
            }
            if ($status === 'closed') {
                $resolution = $this->pick($resolutions);
                $closedAt = $created->modify('+' . $this->between(20, 90) . ' minutes');
                $timeline[] = ['by' => $sup['key'], 'type' => 'status', 'body' => 'الحالة: مغلق (' . $resLabels[$resolution] . ')', 'at' => $closedAt];
            }

            $out[] = [
                'type' => $type, 'status' => $status, 'resolution' => $resolution, 'zone' => $zoneCode, 'vehicle' => $vehicleIdx, 'plate' => $plate,
                'description' => $this->pick(self::INCIDENT_TEXT[$type]), 'reporter' => $this->pick($team)['key'], 'handled_by' => $handledBy,
                'lat' => round($z['lat'] + ($this->r() - 0.5) * 0.0008, 7), 'lng' => round($z['lng'] + ($this->r() - 0.5) * 0.0008, 7),
                'accuracy' => $this->between(5, 40), 'created' => $created, 'closed_at' => $closedAt, 'timeline' => $timeline,
            ];
        }

        return $out;
    }

    // ------------------------------------------------------------------ rng helpers

    private function r(): float
    {
        return mt_rand() / mt_getrandmax();
    }

    private function between(int $a, int $b): int
    {
        return mt_rand($a, $b);
    }

    private function chance(float $p): bool
    {
        return $this->r() < $p;
    }

    private function pick(array $a): mixed
    {
        return $a[mt_rand(0, count($a) - 1)];
    }

    private function pickWeighted(array $weights): mixed
    {
        $x = $this->r() * array_sum($weights);
        foreach ($weights as $k => $w) {
            if (($x -= $w) <= 0) {
                return $k;
            }
        }

        return array_key_last($weights);
    }

    private function shuffle(array $a): array
    {
        for ($i = count($a) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$a[$i], $a[$j]] = [$a[$j], $a[$i]];
        }

        return array_values($a);
    }

    private function gauss(float $mean, float $sd): float
    {
        return $mean + $sd * (($this->r() + $this->r() + $this->r() + $this->r() - 2.0) * 1.7);
    }
}

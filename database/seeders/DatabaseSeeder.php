<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DatabaseSeeder يضيف حسابات وبيانات تجريبية. أنشئ حساب الإدارة عبر php artisan ops:make-admin.');
        }

        $password = (string) env('SEED_PASSWORD', '');
        if (strlen($password) < 16 || strlen($password) > 72) {
            throw new RuntimeException('عرّف SEED_PASSWORD محلياً بطول 16 إلى 72 بايت قبل إنشاء الحسابات التجريبية.');
        }

        User::firstOrCreate(['phone' => '0500000001'], ['name' => 'مدير النظام', 'role' => 'admin', 'password' => $password]);
        User::firstOrCreate(['phone' => '0500000002'], ['name' => 'غرفة العمليات', 'role' => 'control', 'password' => $password]);
        User::firstOrCreate(['phone' => '0500000003'], ['name' => 'مشرف ميداني (تجريبي)', 'role' => 'supervisor', 'password' => $password]);

        $event = Event::firstOrCreate(['name' => 'فعالية تجريبية'], [
            'location' => 'الرياض',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => 'active',
        ]);

        foreach ([
            ['name' => 'موقف VIP - A',        'code' => 'VIP-A', 'zone_type' => 'parking',      'capacity' => 40,  'sort_order' => 1],
            ['name' => 'مواقف الزوار - B',    'code' => 'VIS-B', 'zone_type' => 'parking',      'capacity' => 300, 'sort_order' => 2],
            ['name' => 'منطقة التحميل 1',      'code' => 'LB-1',  'zone_type' => 'loading_bay',  'capacity' => 12,  'sort_order' => 3],
        ] as $zone) {
            $event->zones()->firstOrCreate(['code' => $zone['code']], $zone + ['alert_threshold' => 80]);
        }

        $samples = [
            ['plate_number' => 'ح ص ب 1234', 'vehicle_type' => 'car', 'driver_name' => 'عبدالله (مثال)', 'driver_phone' => '0555555555',
             'permit_category' => 'vip', 'note_level' => 'allow',
             'special_notes' => 'سيارة مدير المعرض — يُسمح بالتجول بحرية داخل المسارات المحددة دون إيقاف.'],
            ['plate_number' => 'أ ب ر 7788', 'vehicle_type' => 'truck', 'driver_name' => 'سائق مورد (مثال)', 'driver_phone' => '0566666666',
             'organization' => 'شركة معدات الصوت', 'permit_category' => 'loading', 'note_level' => 'warning',
             'special_notes' => 'شاحنة معدات صوت — مدة التفريغ القصوى 30 دقيقة في منطقة التحميل.'],
        ];
        foreach ($samples as $s) {
            Vehicle::firstOrCreate(['plate_number' => $s['plate_number']], $s);
        }
    }
}

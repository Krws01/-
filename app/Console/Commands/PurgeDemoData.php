<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeDemoData extends Command
{
    protected $signature = 'demo:purge {--force : بدون سؤال تأكيد}';

    protected $description = 'حذف كل بيانات العرض التجريبية (أعضاء @demo.invalid، فعاليات «(تجريبي)»، مركبات «(تجريبي)»)';

    public function handle(): int
    {
        $events = Event::where('name', 'like', '%(تجريبي)')->count();
        $users = User::where('email', 'like', '%@demo.invalid')->count();
        $vehicles = Vehicle::where('driver_name', 'like', '%(تجريبي)')->count();

        $this->line("سيُحذف: {$events} فعالية (مع مناطقها وحركاتها وبلاغاتها وورديّاتها)، {$users} عضو، {$vehicles} مركبة.");

        if (!$events && !$users && !$vehicles) {
            $this->info('لا توجد بيانات عرض.');

            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm('هل أنت متأكد؟ لا يمكن التراجع.')) {
            return self::FAILURE;
        }

        DB::transaction(function () {
            Event::where('name', 'like', '%(تجريبي)')->delete();            // يحذف تتابعياً: مناطق، حركات، بلاغات، ورديات، عضويات، تقييمات
            User::where('email', 'like', '%@demo.invalid')->delete();       // يحذف الخبرات وما تبقى من عضوياتهم
            Vehicle::where('driver_name', 'like', '%(تجريبي)')->delete();
        });

        $this->info('تم حذف بيانات العرض. (صور البلاغات التجريبية غير موجودة أصلاً.)');

        return self::SUCCESS;
    }
}

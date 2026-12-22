<?php

namespace App\Console\Commands;

use App\Models\Shift;
use Illuminate\Console\Command;

class MarkAbsentShifts extends Command
{
    protected $signature = 'attendance:mark-absent';

    protected $description = 'تحويل الورديات المنتهية بدون تسجيل حضور إلى «غائب»';

    public function handle(): int
    {
        $n = Shift::where('attendance_status', 'scheduled')
            ->whereNull('check_in_at')
            ->where('ends_at', '<=', now())
            ->update(['attendance_status' => 'absent']);

        $this->info("تم تسجيل {$n} وردية كغياب.");

        return self::SUCCESS;
    }
}

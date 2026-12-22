<?php

namespace App\Console\Commands;

use App\Services\OccupancyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcileZones extends Command
{
    protected $signature = 'zones:reconcile {--fix : تصحيح العدّادات حسب مجموع الحركات}';

    protected $description = 'مقارنة عدّاد كل منطقة بمجموع حركاتها المسجّلة';

    public function handle(OccupancyService $service): int
    {
        $diffs = $service->reconcile((bool) $this->option('fix'));

        if (!$diffs) {
            $this->info('كل العدّادات متطابقة مع الحركات.');
            return self::SUCCESS;
        }

        foreach ($diffs as $d) {
            $line = "{$d['zone']}: المخزّن {$d['stored']} / حسب الحركات {$d['computed']}";
            $this->warn($line);
            Log::warning('zones:reconcile mismatch - ' . $line);
        }

        return $this->option('fix') ? self::SUCCESS : self::FAILURE;
    }
}

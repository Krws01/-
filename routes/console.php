<?php

use Illuminate\Support\Facades\Schedule;

// تحقق دوري: هل عدّادات المناطق تطابق مجموع الحركات؟ (يسجّل تحذيراً في اللوج فقط)
Schedule::command('zones:reconcile')->everyTenMinutes();

// الورديات المنتهية بلا حضور تُسجَّل غياباً
Schedule::command('attendance:mark-absent')->everyFiveMinutes();

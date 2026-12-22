<?php

return [
    // TLS terminates at the web server or a specifically trusted reverse proxy.
    'force_https' => (bool) env('FORCE_HTTPS', env('APP_ENV', 'production') === 'production'),

    // سماحية التأخير بالدقائق بعد بداية الوردية قبل اعتبار الحاضر «متأخراً»
    'attendance_grace_minutes' => (int) env('ATTENDANCE_GRACE_MINUTES', 15),

    // كم دقيقة قبل بداية الوردية يُفتح تسجيل الحضور
    'attendance_early_minutes' => (int) env('ATTENDANCE_EARLY_MINUTES', 30),

    // true = رفض تسجيل الحضور خارج نطاق المنطقة (الافتراضي: يُسجَّل مع علامة «خارج النطاق»)
    'attendance_strict_geo' => (bool) env('ATTENDANCE_STRICT_GEO', false),

    // الحد الأدنى للعمر في الملف الشخصي
    'min_age' => 18,
];

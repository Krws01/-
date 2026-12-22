<?php

namespace App\Support;

/** مسار حالات البلاغ: جديد ← قيد المعالجة ← مغلق (الأدمن فقط يعيد فتح المغلق). */
final class IncidentFlow
{
    /** @return string[] الحالات المسموح الانتقال إليها */
    public static function allowed(string $from, bool $isAdmin): array
    {
        return match ($from) {
            'new'         => ['in_progress', 'closed'],
            'in_progress' => ['closed'],
            'closed'      => $isAdmin ? ['in_progress'] : [],
            default       => [],
        };
    }

    public static function canMove(string $from, string $to, bool $isAdmin): bool
    {
        return in_array($to, self::allowed($from, $isAdmin), true);
    }
}

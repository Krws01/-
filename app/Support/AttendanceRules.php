<?php

namespace App\Support;

use DateTimeInterface;

/** قواعد الحضور (دوال صرفة قابلة للاختبار بدون قاعدة بيانات). */
final class AttendanceRules
{
    /** present | late حسب وقت الحضور مقابل بداية الوردية + السماحية. */
    public static function classify(DateTimeInterface $start, DateTimeInterface $at, int $graceMinutes): string
    {
        return $at->getTimestamp() > $start->getTimestamp() + $graceMinutes * 60 ? 'late' : 'present';
    }

    /** too_early | open | ended */
    public static function windowState(DateTimeInterface $start, DateTimeInterface $end, DateTimeInterface $now, int $earlyMinutes): string
    {
        $t = $now->getTimestamp();

        if ($t < $start->getTimestamp() - $earlyMinutes * 60) {
            return 'too_early';
        }

        return $t > $end->getTimestamp() ? 'ended' : 'open';
    }

    /**
     * ok | outside | no_location | not_configured
     * تُسمح سماحية بمقدار دقة الـ GPS (بحد أقصى 100م) حتى لا يُظلم من إشارته ضعيفة.
     */
    public static function geoStatus(?float $lat, ?float $lng, ?float $zoneLat, ?float $zoneLng, ?int $radius, ?int $accuracy): string
    {
        if ($zoneLat === null || $zoneLng === null || !$radius) {
            return 'not_configured';
        }
        if ($lat === null || $lng === null) {
            return 'no_location';
        }

        $tolerance = min(max((int) $accuracy, 0), 100);

        return Geo::distanceM($lat, $lng, $zoneLat, $zoneLng) <= $radius + $tolerance ? 'ok' : 'outside';
    }
}

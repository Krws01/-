<?php

namespace Tests\Unit;

use App\Support\AttendanceRules;
use App\Support\Geo;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class AttendanceRulesTest extends TestCase
{
    private function t(string $hm): DateTimeImmutable
    {
        return new DateTimeImmutable("2026-12-20 {$hm}:00");
    }

    public function test_distance_zero_and_one_degree_latitude(): void
    {
        $this->assertEqualsWithDelta(0.0, Geo::distanceM(24.7136, 46.6753, 24.7136, 46.6753), 0.001);
        $this->assertEqualsWithDelta(111195.0, Geo::distanceM(24.0, 46.0, 25.0, 46.0), 200.0);
    }

    public function test_classify_present_within_grace_and_late_after(): void
    {
        $start = $this->t('16:00');
        $this->assertSame('present', AttendanceRules::classify($start, new DateTimeImmutable('2026-12-20 16:15:00'), 15));
        $this->assertSame('late', AttendanceRules::classify($start, new DateTimeImmutable('2026-12-20 16:15:01'), 15));
        $this->assertSame('present', AttendanceRules::classify($start, $this->t('15:40'), 15));
    }

    public function test_window_state(): void
    {
        $s = $this->t('16:00');
        $e = $this->t('23:00');
        $this->assertSame('too_early', AttendanceRules::windowState($s, $e, $this->t('15:20'), 30));
        $this->assertSame('open', AttendanceRules::windowState($s, $e, $this->t('15:30'), 30));
        $this->assertSame('open', AttendanceRules::windowState($s, $e, $this->t('23:00'), 30));
        $this->assertSame('ended', AttendanceRules::windowState($s, $e, new DateTimeImmutable('2026-12-20 23:00:01'), 30));
    }

    public function test_geo_status(): void
    {
        $zl = 24.7136;
        $zg = 46.6753;
        $this->assertSame('ok', AttendanceRules::geoStatus(24.7136, 46.6753, $zl, $zg, 100, 10));
        // ~222م بعيداً بدقة 0: خارج النطاق
        $this->assertSame('outside', AttendanceRules::geoStatus(24.7156, 46.6753, $zl, $zg, 100, 0));
        // ~111م بعيداً مع دقة 50م: داخل (100 + 50)
        $this->assertSame('ok', AttendanceRules::geoStatus(24.7146, 46.6753, $zl, $zg, 100, 50));
        // سماحية الدقة لا تتجاوز 100م: 222م مقابل 100 + 100 = 200
        $this->assertSame('outside', AttendanceRules::geoStatus(24.7156, 46.6753, $zl, $zg, 100, 500));
    }

    public function test_geo_status_when_unavailable(): void
    {
        $this->assertSame('no_location', AttendanceRules::geoStatus(null, null, 24.7, 46.6, 100, null));
        $this->assertSame('not_configured', AttendanceRules::geoStatus(24.7, 46.6, null, null, 100, 5));
        $this->assertSame('not_configured', AttendanceRules::geoStatus(24.7, 46.6, 24.7, 46.6, null, 5));
        $this->assertSame('not_configured', AttendanceRules::geoStatus(24.7, 46.6, 24.7, 46.6, 0, 5));
    }
}

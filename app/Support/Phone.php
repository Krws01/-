<?php

namespace App\Support;

final class Phone
{
    /** يوحّد الأرقام السعودية إلى 05xxxxxxxx ويُبقي غيرها أرقاماً فقط. */
    public static function normalize(?string $raw): string
    {
        if ($raw === null || trim($raw) === '') {
            return '';
        }

        $d = preg_replace('/\D+/', '', PlateNormalizer::latinDigits($raw)) ?? '';

        if (str_starts_with($d, '00966')) {
            $d = substr($d, 2);
        }
        if (str_starts_with($d, '966') && strlen($d) === 12) {
            return '0' . substr($d, 3);
        }
        if (strlen($d) === 9 && $d[0] === '5') {
            return '0' . $d;
        }

        return $d;
    }

    public static function whatsappUrl(?string $normalized): ?string
    {
        if (!$normalized) {
            return null;
        }
        if (preg_match('/^05\d{8}$/', $normalized)) {
            return 'https://wa.me/966' . substr($normalized, 1);
        }

        return 'https://wa.me/' . $normalized;
    }

    public static function telUrl(?string $normalized): ?string
    {
        return $normalized ? 'tel:' . $normalized : null;
    }
}

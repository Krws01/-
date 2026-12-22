<?php

namespace App\Support;

/**
 * توحيد صيغة لوحات المركبات للبحث السريع.
 *
 * "ح ص ب ١٢٣٤" و "JXB 1234" و "jxb-1234"  =>  "JXB1234"
 * (الحروف العربية تُحوَّل لمقابلها اللاتيني حسب جدول اللوحات السعودية)
 */
final class PlateNormalizer
{
    private const DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    private const LETTERS = [
        'أ' => 'A', 'إ' => 'A', 'آ' => 'A', 'ا' => 'A',
        'ب' => 'B', 'ح' => 'J', 'د' => 'D', 'ر' => 'R',
        'س' => 'S', 'ص' => 'X', 'ط' => 'T', 'ع' => 'E',
        'ق' => 'G', 'ك' => 'K', 'ک' => 'K', 'ل' => 'L',
        'م' => 'Z', 'ن' => 'N', 'ه' => 'H', 'و' => 'U',
        'ى' => 'V', 'ي' => 'V', 'ی' => 'V',
    ];

    public static function latinDigits(string $value): string
    {
        return strtr($value, self::DIGITS);
    }

    /** الصيغة المستخدمة في البحث والفهرسة. */
    public static function normalize(?string $input): string
    {
        if ($input === null || $input === '') {
            return '';
        }

        $s = self::latinDigits($input);
        $s = str_replace('ـ', '', $s);           // التطويل (هـ)
        $s = strtr($s, self::LETTERS);

        return preg_replace('/[^A-Z0-9]/', '', strtoupper($s)) ?? '';
    }

    /** الصيغة المعروضة: إزالة المسافات الزائدة فقط. */
    public static function display(?string $input): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $input) ?? '');
    }
}

<?php

namespace Tests\Unit;

use App\Support\Phone;
use App\Support\PlateNormalizer;
use PHPUnit\Framework\TestCase;

class PlateNormalizerTest extends TestCase
{
    public function test_arabic_plate_with_spaces_and_hindi_digits(): void
    {
        $this->assertSame('JXB1234', PlateNormalizer::normalize('ح ص ب ١٢٣٤'));
    }

    public function test_latin_plate_is_uppercased_and_cleaned(): void
    {
        $this->assertSame('JXB1234', PlateNormalizer::normalize(' jxb-1234 '));
    }

    public function test_arabic_and_latin_forms_match(): void
    {
        $this->assertSame(
            PlateNormalizer::normalize('أ ب ر 7788'),
            PlateNormalizer::normalize('ABR 7788')
        );
    }

    public function test_alef_variants_and_yaa_variants(): void
    {
        $this->assertSame('AAAV1', PlateNormalizer::normalize('أإآى 1'));
        $this->assertSame('V1', PlateNormalizer::normalize('ي1'));
    }

    public function test_haa_with_tatweel(): void
    {
        $this->assertSame('H5', PlateNormalizer::normalize('هـ 5'));
    }

    public function test_persian_digits_and_empty_input(): void
    {
        $this->assertSame('1234', PlateNormalizer::normalize('۱۲۳۴'));
        $this->assertSame('', PlateNormalizer::normalize(''));
        $this->assertSame('', PlateNormalizer::normalize(null));
        $this->assertSame('', PlateNormalizer::normalize('--  --'));
    }

    public function test_display_collapses_whitespace(): void
    {
        $this->assertSame('ح ص ب 1234', PlateNormalizer::display("  ح   ص  ب\t1234 "));
    }

    public function test_phone_normalization(): void
    {
        $this->assertSame('0551234567', Phone::normalize('055 123 4567'));
        $this->assertSame('0551234567', Phone::normalize('+966551234567'));
        $this->assertSame('0551234567', Phone::normalize('00966551234567'));
        $this->assertSame('0551234567', Phone::normalize('551234567'));
        $this->assertSame('0551234567', Phone::normalize('٠٥٥١٢٣٤٥٦٧'));
        $this->assertSame('', Phone::normalize(null));
        $this->assertSame('', Phone::normalize('  '));
    }

    public function test_whatsapp_and_tel_urls(): void
    {
        $this->assertSame('https://wa.me/966551234567', Phone::whatsappUrl('0551234567'));
        $this->assertSame('tel:0551234567', Phone::telUrl('0551234567'));
        $this->assertNull(Phone::whatsappUrl(''));
    }
}

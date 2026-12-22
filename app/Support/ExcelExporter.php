<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

final class ExcelExporter
{
    /** @param list<string> $columns @param iterable<list<mixed>> $rows */
    public static function download(string $filename, string $title, array $columns, iterable $rows): BinaryFileResponse
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('تصدير Excel يحتاج إلى تفعيل إضافة PHP Zip.');
        }

        $path = tempnam(sys_get_temp_dir(), 'flow-excel-');
        $sheetPath = tempnam(sys_get_temp_dir(), 'flow-sheet-');
        abort_if($path === false || $sheetPath === false, 500, 'تعذر تجهيز ملف Excel.');

        try {
            $columnCount = count($columns);
            $lastColumn = self::columnName($columnCount);
            $sheet = fopen($sheetPath, 'wb');
            if ($sheet === false) {
                throw new \RuntimeException('تعذر إنشاء ورقة Excel.');
            }

            fwrite($sheet, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>');
            fwrite($sheet, '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">');
            fwrite($sheet, '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>');
            fwrite($sheet, '<sheetViews><sheetView showGridLines="0" rightToLeft="1" zoomScale="90" workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A5" sqref="A5"/></sheetView></sheetViews>');
            fwrite($sheet, '<sheetFormatPr defaultRowHeight="20"/><cols>');
            foreach ($columns as $index => $column) {
                $width = in_array($column, ['الوصف', 'ملاحظة'], true) ? 34 : (in_array($column, ['العضو', 'المبلّغ', 'المعالِج'], true) ? 23 : 18);
                $columnIndex = $index + 1;
                fwrite($sheet, '<col min="' . $columnIndex . '" max="' . $columnIndex . '" width="' . $width . '" customWidth="1"/>');
            }
            fwrite($sheet, '</cols><sheetData>');

            fwrite($sheet, '<row r="1" ht="36" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>' . self::xml($title) . '</t></is></c></row>');
            fwrite($sheet, '<row r="2" ht="24" customHeight="1"><c r="A2" s="2" t="inlineStr"><is><t>' . self::xml('تاريخ التصدير: ' . now()->format('Y-m-d H:i')) . '</t></is></c></row>');
            fwrite($sheet, '<row r="4" ht="28" customHeight="1">');
            foreach ($columns as $index => $column) {
                $cell = self::columnName($index + 1) . '4';
                fwrite($sheet, '<c r="' . $cell . '" s="3" t="inlineStr"><is><t>' . self::xml($column) . '</t></is></c>');
            }
            fwrite($sheet, '</row>');

            $rowNumber = 4;
            foreach ($rows as $row) {
                $rowNumber++;
                $style = $rowNumber % 2 === 0 ? 5 : 4;
                fwrite($sheet, '<row r="' . $rowNumber . '">');
                foreach (array_values($row) as $index => $value) {
                    $cell = self::columnName($index + 1) . $rowNumber;
                    fwrite($sheet, '<c r="' . $cell . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . self::xml((string) ($value ?? '')) . '</t></is></c>');
                }
                fwrite($sheet, '</row>');
            }

            $lastRow = max(4, $rowNumber);
            fwrite($sheet, '</sheetData><autoFilter ref="A4:' . $lastColumn . $lastRow . '"/><mergeCells count="2"><mergeCell ref="A1:' . $lastColumn . '1"/><mergeCell ref="A2:' . $lastColumn . '2"/></mergeCells>');
            fwrite($sheet, '<printOptions horizontalCentered="1"/><pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/><pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>');
            fclose($sheet);

            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('تعذر إنشاء ملف Excel.');
            }
            $zip->addFromString('[Content_Types].xml', self::contentTypes());
            $zip->addFromString('_rels/.rels', self::rootRelationships());
            $zip->addFromString('xl/workbook.xml', self::workbook());
            $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelationships());
            $zip->addFromString('xl/styles.xml', self::styles());
            $zip->addFile($sheetPath, 'xl/worksheets/sheet1.xml');
            $zip->close();
        } catch (\Throwable $exception) {
            @unlink($path);
            @unlink($sheetPath);
            throw $exception;
        }

        @unlink($sheetPath);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private static function xml(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? $value;

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)) . $name;
            $number = intdiv($number, 26);
        }

        return $name;
    }

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private static function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView/></bookViews><sheets><sheet name="تقرير" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private static function workbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4"><font><name val="Calibri"/><color rgb="FF0B1F3A"/><sz val="11"/></font>'
            . '<font><name val="Calibri"/><b/><color rgb="FFFFFFFF"/><sz val="18"/></font>'
            . '<font><name val="Calibri"/><color rgb="FF687789"/><sz val="10"/></font>'
            . '<font><name val="Calibri"/><color rgb="FF0B1F3A"/><sz val="10"/></font></fonts>'
            . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0B1F3A"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF3F6FA"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFD8E2EC"/></left><right style="thin"><color rgb="FFD8E2EC"/></right><top style="thin"><color rgb="FFD8E2EC"/></top><bottom style="thin"><color rgb="FFD8E2EC"/></bottom><diagonal/></border>'
            . '<border><left/><right/><top/><bottom style="medium"><color rgb="FF00AEEF"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top" wrapText="1"/></xf></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }
}

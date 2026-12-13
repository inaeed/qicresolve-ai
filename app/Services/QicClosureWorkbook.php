<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class QicClosureWorkbook
{
    public function create(string $code, array $sections): string
    {
        $path = tempnam(sys_get_temp_dir(), 'qic-report-');

        if ($path === false) {
            throw new RuntimeException('Berkas laporan sementara tidak dapat dibuat.');
        }

        try {
            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Arsip Excel tidak dapat dibuka.');
            }

            $files = [
                '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
                '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
                'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Laporan Issue" sheetId="1" r:id="rId1"/></sheets></workbook>',
                'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
                'xl/styles.xml' => '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF12384B"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
                'xl/worksheets/sheet1.xml' => $this->sheet($code, $sections),
            ];
            foreach ($files as $name => $xml) {
                if (! $zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8"?>'.$xml)) {
                    throw new RuntimeException('Isi laporan Excel tidak dapat ditulis.');
                }
            }
            if (! $zip->close()) {
                throw new RuntimeException('Arsip Excel tidak dapat disimpan.');
            }
        } catch (\Throwable $exception) {
            unset($zip);
            if (is_file($path)) {
                unlink($path);
            }
            throw $exception;
        }

        return $path;
    }

    private function sheet(string $code, array $sections): string
    {
        $rows = [[['Laporan Penutupan · '.$code], 1]];
        foreach ($sections as $title => $sectionRows) {
            $rows[] = [[], 0];
            $rows[] = [[$title], 1];
            foreach ($sectionRows as $cells) {
                $rows[] = [$cells, 0];
            }
        }

        $xml = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="1" width="32" customWidth="1"/><col min="2" max="2" width="62" customWidth="1"/><col min="3" max="6" width="24" customWidth="1"/></cols><sheetData>';
        foreach ($rows as $index => [$cells, $style]) {
            $number = $index + 1;
            $xml .= '<row r="'.$number.'">';
            foreach ($cells as $column => $value) {
                $coordinate = chr(65 + $column).$number;
                if (is_int($value) || is_float($value)) {
                    $xml .= '<c r="'.$coordinate.'" s="'.$style.'"><v>'.$value.'</v></c>';

                    continue;
                }

                $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');
                $xml .= '<c r="'.$coordinate.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }
}

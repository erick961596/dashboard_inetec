<?php
declare(strict_types=1);

/**
 * Generador mínimo de archivos Excel (.xlsx) sin librerías externas.
 * $sheets = ['Nombre hoja' => ['headers' => [...], 'rows' => [[...], ...], 'money' => [indices de columnas]]]
 */
function xlsx_download(string $filename, array $sheets): never {
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    xlsx_write($tmp, $sheets);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w\-.]/', '_', $filename) . '"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: no-store');
    readfile($tmp);
    @unlink($tmp);
    exit;
}

function xlsx_col(int $i): string { $s = ''; $i++; while ($i > 0) { $m = ($i - 1) % 26; $s = chr(65 + $m) . $s; $i = intdiv($i - $m, 26); } return $s; }
function xlsx_esc($v): string { return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$v), ENT_XML1 | ENT_QUOTES, 'UTF-8'); }

function xlsx_write(string $path, array $sheets): void {
    if (!class_exists('ZipArchive')) throw new RuntimeException('La extensión zip de PHP no está habilitada');
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $n = count($sheets);
    $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
    for ($i = 1; $i <= $n; $i++) $ct .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
    $zip->addFromString('[Content_Types].xml', $ct . '</Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
    $i = 0;
    foreach ($sheets as $name => $sheet) {
        $i++;
        $safe = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', (string)$name), 0, 31);
        $wb .= '<sheet name="' . xlsx_esc($safe) . '" sheetId="' . $i . '" r:id="rId' . $i . '"/>';
        $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        $zip->addFromString("xl/worksheets/sheet$i.xml", xlsx_sheet($sheet));
    }
    $rels .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    $zip->addFromString('xl/workbook.xml', $wb . '</sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', $rels);
    // Estilos: 0 normal, 1 encabezado (negrita + fondo), 2 moneda
    $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF1E3A5F"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="3"><xf/><xf fontId="1" fillId="2" applyFont="1" applyFill="1"/><xf numFmtId="164" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
    $zip->close();
}

function xlsx_sheet(array $sheet): string {
    $headers = $sheet['headers'] ?? [];
    $money = array_flip($sheet['money'] ?? []);
    $all = array_merge([$headers], $sheet['rows'] ?? []);
    $widths = [];
    foreach ($all as $r) foreach (array_values($r) as $c => $v) $widths[$c] = min(60, max($widths[$c] ?? 8, mb_strlen((string)$v) + 2));
    $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
    $x .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
    if ($widths) { $x .= '<cols>'; foreach ($widths as $c => $w) $x .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>'; $x .= '</cols>'; }
    $x .= '<sheetData>';
    foreach ($all as $ri => $r) {
        $rn = $ri + 1;
        $x .= '<row r="' . $rn . '">';
        foreach (array_values($r) as $c => $v) {
            $ref = xlsx_col($c) . $rn;
            if ($ri === 0) { $x .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . xlsx_esc($v) . '</t></is></c>'; continue; }
            if ($v === null || $v === '') { $x .= '<c r="' . $ref . '"/>'; continue; }
            if ((is_int($v) || is_float($v)) || (isset($money[$c]) && is_numeric($v))) {
                $x .= '<c r="' . $ref . '"' . (isset($money[$c]) ? ' s="2"' : '') . '><v>' . (0 + $v) . '</v></c>';
            } else {
                $x .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . xlsx_esc($v) . '</t></is></c>';
            }
        }
        $x .= '</row>';
    }
    $x .= '</sheetData>';
    if ($headers) $x .= '<autoFilter ref="A1:' . xlsx_col(count($headers) - 1) . max(1, count($all)) . '"/>';
    return $x . '</worksheet>';
}

<?php
declare(strict_types=1);

final class Exportador
{
    public static function filas(array $reporte): array
    {
        $filas = [['SOFI - Reporte financiero', 'Valor'], ['Propiedad', $reporte['propiedad']['codigo']],
            ['Periodo', $reporte['periodo']], ['Estado', $reporte['estado']],
            ['Comision (%)', $reporte['porcentaje_comision']]];
        foreach ($reporte['totales'] as $campo => $valor) { $filas[] = [str_replace('_',' ', $campo), (string) $valor]; }
        $filas[] = ['Informe mensual', $reporte['informe']['contenido'] ?? 'Sin informe'];
        $filas[] = ['Fecha de cierre', $reporte['fecha_cierre'] ?? 'Sin cerrar'];
        return $filas;
    }

    public static function enviar(array $reporte, string $formato): never
    {
        $filas = self::filas($reporte);
        $filename = 'SOFI-' . (int) $reporte['propiedad']['id'] . '-' . $reporte['periodo'] . '.' . $formato;
        $tipos = ['pdf'=>'application/pdf', 'xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'csv'=>'text/csv; charset=UTF-8'];
        $contenido = match ($formato) {
            'pdf' => self::pdf($filas), 'xlsx' => self::xlsx($filas), 'csv' => self::csv($filas),
            default => throw new InvalidArgumentException('Formato no admitido.')
        };
        header('Content-Type: ' . $tipos[$formato]);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo $contenido;
        exit;
    }

    public static function csv(array $filas): string
    {
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, "\xEF\xBB\xBF");
        foreach ($filas as $fila) {
            $fila = array_map(static function ($valor): string {
                $valor = (string) $valor;
                return preg_match('/^[=+@\-\t\r]/', $valor) ? "'" . $valor : $valor;
            }, $fila);
            fputcsv($stream, $fila, ',', '"', '');
        }
        rewind($stream);
        $result = stream_get_contents($stream);
        fclose($stream);
        return $result;
    }

    public static function xlsx(array $filas): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sofi-xlsx-');
        if ($path === false) { throw new RuntimeException('No se pudo crear el reporte.'); }
        try {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) { throw new RuntimeException('No se pudo abrir el reporte.'); }
            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Finanzas" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
            $sheet = '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="1" width="30" customWidth="1"/><col min="2" max="2" width="80" customWidth="1"/></cols><sheetData>';
            foreach ($filas as $i => $fila) {
                $r = $i + 1;
                $sheet .= '<row r="' . $r . '">';
                foreach ($fila as $j => $valor) {
                    $ref = ($j === 0 ? 'A' : 'B') . $r;
                    // All cells use inline strings, so untrusted content cannot become formulas.
                    $text = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string) $valor);
                    $sheet .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></is></c>';
                }
                $sheet .= '</row>';
            }
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet . '</sheetData></worksheet>');
            $zip->close();
            $bytes = file_get_contents($path);
            if ($bytes === false) { throw new RuntimeException('No se pudo leer el reporte.'); }
            return $bytes;
        } finally { if (is_file($path)) { unlink($path); } }
    }

    public static function pdf(array $filas): string
    {
        $lineas = [];
        foreach ($filas as $fila) {
            $text = iconv('UTF-8', 'Windows-1252//TRANSLIT', implode(': ', $fila));
            $text = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', $text);
            foreach (explode("\n", wordwrap($text, 80, "\n", true)) as $line) { $lineas[] = $line; }
        }
        $paginas = array_chunk($lineas, 42);
        $objects = [1=>'<< /Type /Catalog /Pages 2 0 R >>', 2=>'', 3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>'];
        $kids = [];
        foreach ($paginas as $i => $lines) {
            $page = 4 + 2 * $i; $stream = $page + 1; $kids[] = "$page 0 R";
            $content = "BT /F1 10 Tf 45 790 Td 16 TL\n";
            foreach ($lines as $line) {
                $line = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                $content .= "($line) Tj T*\n";
            }
            $content .= '(Pagina ' . ($i+1) . ' de ' . count($paginas) . ") Tj ET\n";
            $objects[$page] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents $stream 0 R >>";
            $objects[$stream] = '<< /Length ' . strlen($content) . ">>\nstream\n$content" . 'endstream';
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($paginas) . ' >>';
        ksort($objects); $pdf = "%PDF-1.4\n"; $offsets = [0];
        foreach ($objects as $id => $obj) { $offsets[$id] = strlen($pdf); $pdf .= "$id 0 obj\n$obj\nendobj\n"; }
        $xref = strlen($pdf); $pdf .= 'xref' . "\n0 " . (count($objects)+1) . "\n0000000000 65535 f \n";
        for ($id=1; $id<=count($objects); $id++) { $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]); }
        return $pdf . 'trailer << /Size ' . (count($objects)+1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}

<?php

namespace App\Libraries;

/** Lectura y escritura de CSV tolerante con lo que guarda Excel (BOM, ANSI, coma o punto y coma). */
class CsvHelper
{
    /** Filas del CSV (arreglos de celdas), sin líneas vacías. */
    public static function read(string $path, int $maxRows = 5000): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        // Delimitador: el más frecuente en la primera línea
        $first = strtok($content, "\r\n") ?: '';
        $best  = ',';
        $max   = -1;
        foreach ([',', ';', "\t"] as $d) {
            $n = substr_count($first, $d);
            if ($n > $max) {
                $max  = $n;
                $best = $d;
            }
        }

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $content);
        rewind($fh);

        $rows = [];
        while (($r = fgetcsv($fh, 0, $best, '"', '')) !== false) {
            if (!array_filter($r, fn ($v) => trim((string) $v) !== '')) {
                continue;
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), $r);
            if (count($rows) > $maxRows) {
                break;
            }
        }
        fclose($fh);

        return $rows;
    }

    /** CSV en UTF-8 con BOM (para que Excel respete tildes). */
    public static function build(array $header, array $rows): string
    {
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, $header, ',', '"', '');
        foreach ($rows as $r) {
            fputcsv($fh, $r, ',', '"', '');
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return "\xEF\xBB\xBF" . $csv;
    }

    /** Mayúsculas, sin tildes y con espacios simples. */
    public static function norm(string $s): string
    {
        $s = mb_strtoupper(trim($s), 'UTF-8');
        $s = strtr($s, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $s));
    }

    /** Fecha en d/m/Y, d-m-Y, Y-m-d (con o sin hora) → Y-m-d, o null. */
    public static function date(string $v): ?string
    {
        $v = trim(explode(' ', trim($v))[0]);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd/m/y', 'd.m.Y'] as $fmt) {
            $d = \DateTime::createFromFormat('!' . $fmt, $v);
            if ($d && $d->format($fmt) === $v) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }
}

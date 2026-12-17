<?php

namespace App\Controllers;

use App\Models\DeliveryNoteModel;
use App\Models\FavoriteClientModel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Herramienta aparte: carga un reporte de ventas de Excel, agrega la hoja "Reporte Gerencial"
 * (ventas institucionales vs privadas por día) y lo devuelve renombrado con un prefijo.
 */
class ExcelReportController extends BaseController
{
    /** Prefijos permitidos para el nombre del archivo. */
    public const PREFIXES = [
        'suplidores'  => 'Suplidores D',
        'evergrand'   => 'Evergrand ES',
        'suministros' => 'Suministros H.',
    ];

    private const SHEET_NAME = 'Reporte Gerencial';

    /** Encabezados que se usan (normalizados) y su clave interna. */
    private const HEADERS = [
        'date'   => 'FECHA DE EMISION DEL DOCUMENTO',
        'name'   => 'NOMBRE RAZON SOCIAL O DENOMINACION',
        'amount' => 'VENTAS GRAVADAS LOCALES',
        'status' => 'ESTADO DEL DOCUMENTO',
        'type'   => 'TIPO DE DOCUMENTO',
        'discount' => 'DESCUENTO GENERAL',
    ];

    private const MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    public function index()
    {
        $chk = requerirPermiso('ver_reporte_excel');
        if ($chk !== true) {
            return $chk;
        }

        return view('excel_reports/index', [
            'prefixes' => self::PREFIXES,
            'notes'    => array_map([DeliveryNoteController::class, 'present'], (new DeliveryNoteModel())->pending()),
        ]);
    }

    /** Paso 1: guarda el archivo temporalmente y devuelve los clientes que contiene. */
    public function analyze()
    {
        if (!tienePermiso('ver_reporte_excel')) {
            return $this->jsonError('No tienes permiso para esta acción.', 403);
        }

        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid()) {
            return $this->jsonError('Selecciona un archivo de Excel válido.');
        }
        $original = (string) $file->getClientName();
        if (strtolower(pathinfo($original, PATHINFO_EXTENSION)) !== 'xlsx') {
            return $this->jsonError('El archivo debe ser .xlsx.');
        }
        if ((string) file_get_contents($file->getTempName(), false, null, 0, 2) !== 'PK') {
            return $this->jsonError('El archivo no parece ser un Excel (.xlsx) válido.');
        }

        try {
            $parsed = $this->parseSales($file->getTempName());
        } catch (\Throwable $e) {
            return $this->jsonError($e instanceof \RuntimeException ? $e->getMessage() : 'No se pudo leer el archivo de Excel.');
        }

        // Clientes del archivo agrupados por nombre normalizado
        $clients = [];
        foreach ($parsed['rows'] as $r) {
            $c = &$clients[$r['key']];
            $c ??= ['key' => $r['key'], 'name' => $r['name'], 'docs' => 0, 'total' => 0.0];
            if (!$r['void']) {
                $c['docs']++;
                $c['total'] += $r['amount'];
            }
            unset($c);
        }

        $favorites = [];
        foreach ((new FavoriteClientModel())->findAll() as $fav) {
            $favorites[$this->norm($fav->name)] = true;
        }
        foreach ($clients as &$c) {
            $c['total']    = round($c['total'], 2);
            $c['favorite'] = isset($favorites[$c['key']]);
        }
        unset($c);
        $clients = array_values($clients);
        usort($clients, fn ($a, $b) => [$b['favorite'], $a['name']] <=> [$a['favorite'], $b['name']]);

        // Se guarda el archivo para el paso 2
        $dir = $this->tmpDir();
        $this->cleanOld($dir);
        $token = bin2hex(random_bytes(16));
        $file->move($dir, $token . '.xlsx');
        file_put_contents($dir . $token . '.json', json_encode(['name' => $original]));

        return $this->response->setJSON([
            'status'  => 'success',
            'token'   => $token,
            'clients' => $clients,
            'skipped' => $parsed['skipped'],
        ]);
    }

    /** Claves (nombres normalizados) de los clientes favoritos actuales. */
    public function favorites()
    {
        if (!tienePermiso('ver_reporte_excel')) {
            return $this->jsonError('No tienes permiso para esta acción.', 403);
        }

        $keys = [];
        foreach ((new FavoriteClientModel())->findAll() as $fav) {
            $keys[$this->norm($fav->name)] = true;
        }

        return $this->response->setJSON(['status' => 'success', 'keys' => array_keys($keys)]);
    }

    /** Paso 2: arma la hoja "Reporte Gerencial" y devuelve el archivo (renombrado si se pidió). */
    public function process()
    {
        if (!tienePermiso('ver_reporte_excel')) {
            return $this->jsonError('No tienes permiso para esta acción.', 403);
        }

        $token = (string) $this->request->getPost('token');
        $dir   = $this->tmpDir();
        if (!preg_match('/^[a-f0-9]{32}$/', $token) || !is_file($dir . $token . '.xlsx')) {
            return $this->jsonError('El archivo ya no está disponible. Vuelve a cargarlo.', 410);
        }
        $meta     = json_decode((string) @file_get_contents($dir . $token . '.json'), true) ?: [];
        $original = (string) ($meta['name'] ?? 'reporte.xlsx');

        $base = trim(preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', '', pathinfo($original, PATHINFO_FILENAME)));
        if ($base === '') {
            $base = 'reporte';
        }
        $name = $base;
        if ((string) $this->request->getPost('rename') === '1') {
            $key = (string) $this->request->getPost('prefix');
            if (!isset(self::PREFIXES[$key])) {
                return $this->jsonError('Elige una de las opciones para nombrar el archivo.');
            }
            $name = self::PREFIXES[$key] . ' ' . $base;
        }
        $name .= '.xlsx';

        $selected = json_decode((string) $this->request->getPost('selected'), true);
        $selected = is_array($selected) ? array_flip(array_map('strval', $selected)) : [];

        $path = $dir . $token . '.xlsx';
        try {
            $parsed = $this->parseSales($path);
            $book   = IOFactory::load($path);
            $this->formatDataSheet($book, $parsed['sheet'], $parsed['headRow']);
            $this->buildReport($book, $parsed['rows'], $selected);
            if ((string) $this->request->getPost('include_summary') === '1') {
                $this->buildSummary($book, (new DeliveryNoteModel())->pending());
            }
            // Al abrir el archivo: se cae en la hoja Reporte Gerencial, arriba a la izquierda
            $report = $book->getSheetByName(self::SHEET_NAME);
            if ($report) {
                $book->setActiveSheetIndex($book->getIndex($report));
                $report->setTopLeftCell('A1');
                $report->setSelectedCell('A1');
            }
            $out = tempnam($dir, 'out');
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($out);
            $body = (string) file_get_contents($out);
            @unlink($out);
        } catch (\Throwable $e) {
            return $this->jsonError($e instanceof \RuntimeException ? $e->getMessage() : 'No se pudo generar el reporte.', 500);
        }

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', "attachment; filename*=UTF-8''" . rawurlencode($name))
            ->setHeader('X-File-Name', rawurlencode($name))
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($body);
    }

    // ------------------------------------------------------------------
    // Lectura del reporte
    // ------------------------------------------------------------------

    /**
     * Busca en todas las hojas la fila de encabezados y devuelve las filas útiles:
     * key, name, date (Y-m-d o null si no es una fecha válida), amount, void.
     * @return array{rows: array, skipped: int}
     */
    private function parseSales(string $path): array
    {
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);

        $found = [];
        foreach ($book->getAllSheets() as $sheet) {
            $data = $sheet->toArray(null, true, false, false);

            foreach (array_slice($data, 0, 60, true) as $i => $row) {
                $cols = $this->mapColumns($row);
                if ($cols === null) {
                    continue;
                }
                $found[] = $sheet->getTitle();
                $missing = array_keys(array_filter($cols, fn ($c) => $c === null));
                if ($missing) {
                    throw new \RuntimeException('Faltan columnas en el reporte: ' . implode(', ', array_map(fn ($k) => self::HEADERS[$k], $missing)) . '.');
                }
                return $this->readRows(array_slice($data, $i + 1), $cols) + ['sheet' => $sheet->getTitle(), 'headRow' => $i];
            }
        }

        throw new \RuntimeException('No se encontró la columna "NOMBRE RAZÓN SOCIAL O DENOMINACIÓN" en ninguna hoja del archivo (hojas revisadas: '
            . implode(', ', $book->getSheetNames()) . ').');
    }

    /** Si la fila es la de encabezados devuelve el índice de cada columna usada; si no, null. */
    private function mapColumns(array $row): ?array
    {
        $norm = [];
        foreach ($row as $c => $v) {
            if ($v !== null && $v !== '') {
                $norm[$c] = $this->norm((string) $v);
            }
        }
        $find = function (string $header) use ($norm) {
            foreach ($norm as $c => $v) {
                if ($v === $header) {
                    return $c;
                }
            }
            foreach ($norm as $c => $v) {   // tolera textos extra en el encabezado
                if (str_contains($v, $header)) {
                    return $c;
                }
            }
            return null;
        };

        $name = $find(self::HEADERS['name']);
        if ($name === null) {
            return null;
        }
        $cols = ['name' => $name];
        foreach (['date', 'amount', 'status', 'type', 'discount'] as $k) {
            $cols[$k] = $find(self::HEADERS[$k]);
        }
        return $cols;
    }

    private function readRows(array $data, array $cols): array
    {
        $rows    = [];
        $skipped = 0;
        foreach ($data as $row) {
            $name = trim($this->collapse((string) ($row[$cols['name']] ?? '')));
            if ($name === '') {
                continue;
            }
            $date = $this->parseDate($row[$cols['date']] ?? null);
            if ($date === null) {
                $skipped++;
            }
            $type   = (string) ($row[$cols['type']] ?? '');
            // Venta neta = |ventas gravadas| − descuento general; las notas de crédito restan
            $net = abs($this->parseAmount($row[$cols['amount']] ?? 0)) - $this->parseAmount($row[$cols['discount']] ?? 0);
            if ($this->isCreditNote($type)) {
                $net = -$net;
            }
            $rows[] = [
                'key'    => $this->norm($name),
                'name'   => $name,
                'date'   => $date,
                'amount' => $net,
                // "void" = no cuenta para el reporte: anulados y documentos que no son ventas
                'void'   => str_contains($this->norm((string) ($row[$cols['status']] ?? '')), 'ANULAD')
                    || $this->isExcludedType($type),
            ];
        }

        return ['rows' => $rows, 'skipped' => $skipped];
    }

    /** Las notas de remisión y las facturas de sujeto excluido no se cuentan como venta. */
    private function isExcludedType(string $type): bool
    {
        $t = $this->norm($type);
        return $t !== '' && preg_match('/^(NRE|FSE)\b|NOTA DE REMISION|SUJETO EXCLUIDO/', $t) === 1;
    }

    /** Las notas de crédito entran como valor negativo. */
    private function isCreditNote(string $type): bool
    {
        return preg_match('/^NCE\b|NOTA DE CREDITO/', $this->norm($type)) === 1;
    }

    private function parseDate($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return $v > 20000 ? gmdate('Y-m-d', (int) XlDate::excelToTimestamp((float) $v)) : null;
        }
        $v = trim(explode(' ', trim((string) $v))[0]);   // sin la hora
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y', 'd.m.Y'] as $fmt) {
            $d = \DateTime::createFromFormat('!' . $fmt, $v);
            if ($d && $d->format($fmt) === $v) {
                return $d->format('Y-m-d');
            }
        }
        return null;
    }

    private function parseAmount($v): float
    {
        if (is_numeric($v)) {
            return (float) $v;
        }
        $s = str_replace([',', '$', ' '], '', (string) $v);
        $neg = preg_match('/^\(.*\)$/', $s) === 1;
        $s = trim($s, '()');
        return is_numeric($s) ? ($neg ? -(float) $s : (float) $s) : 0.0;
    }

    /** Mayúsculas, sin tildes y con espacios simples: para comparar nombres y encabezados. */
    private function norm(string $s): string
    {
        $s = mb_strtoupper(trim($s), 'UTF-8');
        $s = strtr($s, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);
        return $this->collapse($s);
    }

    /** Espacios simples (incluye espacios duros, tabuladores y saltos de línea). */
    private function collapse(string $s): string
    {
        $s = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $s);
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $s));
    }

    // ------------------------------------------------------------------
    // Hoja de datos: columnas en orden fijo y con formato
    // ------------------------------------------------------------------

    /** Orden final de columnas: [encabezado a mostrar, nombres posibles en el archivo (normalizados), tipo]. */
    private const DATA_COLUMNS = [
        ['FECHA DE EMISIÓN DEL DOCUMENTO', ['FECHA DE EMISION DEL DOCUMENTO'], 'date', 14],
        ['CLASE DE DOCUMENTO', ['CLASE DE DOCUMENTO'], 'text', 12],
        ['ESTADO DEL DOCUMENTO', ['ESTADO DEL DOCUMENTO'], 'status', 14],
        ['TIPO DE DOCUMENTO', ['TIPO DE DOCUMENTO'], 'text', 34],
        ['CORRELATIVO', ['CORRELATIVO', 'NUMERO DE CONTROL INTERNO'], 'code', 18],
        ['NOMBRE RAZÓN SOCIAL O DENOMINACIÓN', ['NOMBRE RAZON SOCIAL O DENOMINACION'], 'text', 58],
        ['DUI', ['DUI'], 'code', 14],
        ['NIT', ['NIT'], 'code', 18],
        ['NRC', ['NRC'], 'code', 12],
        ['VENTAS EXENTAS', ['VENTAS EXENTAS'], 'money', 15],
        ['VENTAS NO SUJETAS', ['VENTAS NO SUJETAS'], 'money', 15],
        ['VENTAS GRAVADAS LOCALES', ['VENTAS GRAVADAS LOCALES'], 'money', 16],
        ['DESCUENTO GENERAL', ['DESCUENTO GENERAL'], 'money', 15],
        ['DEBITO FISCAL', ['DEBITO FISCAL'], 'money', 15],
        ['SUB-TOTAL', ['SUB-TOTAL'], 'money', 15],
        ['IVA RETENIDO', ['IVA RETENIDO'], 'money', 15],
        ['VENTAS A CUENTA DE TERCEROS NO DOMICILIADOS', ['VENTAS A CUENTA DE TERCEROS NO DOMICILIADOS'], 'money', 18],
        ['DEBITO FISCAL POR VENTAS A CUENTA DE TERCEROS', ['DEBITO FISCAL POR VENTAS A CUENTA DE TERCEROS'], 'money', 18],
        ['TOTAL DE VENTAS', ['TOTAL DE VENTAS'], 'money', 16],
        ['NUMERO DE ANEXO', ['NUMERO DE ANEXO'], 'code', 11],
        ['NÚMERO DE DOCUMENTO', ['NUMERO DE DOCUMENTO'], 'code', 18],
        ['NUMERO DE RESOLUCIÓN', ['NUMERO DE RESOLUCION'], 'code', 22],
        ['SERIE DEL DOCUMENTO', ['SERIE DEL DOCUMENTO'], 'code', 18],
    ];

    /** Reordena las columnas de la hoja de datos y le da formato. Las columnas desconocidas pasan al final. */
    private function formatDataSheet(Spreadsheet $book, string $title, int $headRow): void
    {
        $old = $book->getSheetByName($title);
        if (!$old) {
            return;
        }
        $data = $old->toArray(null, false, false, false);
        $head = $data[$headRow] ?? [];

        // Columna de origen de cada columna destino
        $src  = [];
        $used = [];
        foreach (self::DATA_COLUMNS as $k => [$label, $names]) {
            foreach ($head as $c => $v) {
                if (in_array($this->norm((string) $v), $names, true) && !isset($used[$c])) {
                    $src[$k] = $c;
                    $used[$c] = true;
                    break;
                }
            }
        }
        $extra = array_values(array_filter(array_keys($head), fn ($c) => !isset($used[$c]) && trim((string) $head[$c]) !== ''));

        $index = $book->getIndex($old);
        $old->setTitle('__old' . mt_rand(1000, 9999));
        $ws = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($book, $title);
        $book->addSheet($ws, $index);
        $book->removeSheetByIndex($index + 1);

        // Filas anteriores al encabezado (títulos del reporte): se conservan tal cual
        for ($r = 0; $r < $headRow; $r++) {
            foreach ($data[$r] ?? [] as $c => $v) {
                if ($v !== null && $v !== '') {
                    $ws->setCellValue(Coordinate::stringFromColumnIndex($c + 1) . ($r + 1), $v);
                }
            }
        }

        // Columnas destino presentes (se omiten las que el archivo no trae)
        $cols = [];
        foreach (self::DATA_COLUMNS as $k => $def) {
            if (isset($src[$k])) {
                $cols[] = ['label' => $def[0], 'type' => $def[2], 'width' => $def[3], 'src' => $src[$k]];
            }
        }
        foreach ($extra as $c) {
            $cols[] = ['label' => trim((string) $head[$c]), 'type' => 'text', 'width' => 16, 'src' => $c];
        }

        $hr = $headRow + 1;           // fila del encabezado (1-based)
        $n  = count($cols);
        $lastCol = Coordinate::stringFromColumnIndex(max(1, $n));
        $last = $hr;

        foreach ($cols as $i => $col) {
            $ws->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $hr, $col['label']);
            $ws->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($col['width']);
        }

        // Sumatorias del pie con el mismo criterio del reporte: sin anulados, notas de remisión ni
        // facturas de sujeto excluido; las notas de crédito restan.
        $sumLabels = ['VENTAS GRAVADAS LOCALES', 'DESCUENTO GENERAL', 'DEBITO FISCAL', 'IVA RETENIDO', 'TOTAL DE VENTAS'];
        $sums      = array_fill_keys($sumLabels, 0.0);
        $statusSrc = $typeSrc = null;
        foreach ($cols as $col) {
            if ($col['label'] === 'ESTADO DEL DOCUMENTO') {
                $statusSrc = $col['src'];
            } elseif ($col['label'] === 'TIPO DE DOCUMENTO') {
                $typeSrc = $col['src'];
            }
        }

        $accounting = '_("$"* #,##0.00_);_("$"* \(#,##0.00\);_("$"* "-"??_);_(@_)';
        foreach (array_slice($data, $headRow + 1) as $row) {
            if (!array_filter($row, fn ($v) => $v !== null && $v !== '')) {
                continue;
            }
            $last++;

            $status = (string) ($statusSrc !== null ? ($row[$statusSrc] ?? '') : '');
            $type   = (string) ($typeSrc !== null ? ($row[$typeSrc] ?? '') : '');
            if (!str_contains($this->norm($status), 'ANULAD') && !$this->isExcludedType($type)) {
                $credit = $this->isCreditNote($type);
                foreach ($cols as $col) {
                    if (isset($sums[$col['label']])) {
                        $n = $this->parseAmount($row[$col['src']] ?? 0);
                        $sums[$col['label']] += $credit ? -abs($n) : $n;
                    }
                }
            }

            foreach ($cols as $i => $col) {
                $v = $row[$col['src']] ?? null;
                if ($v === null || $v === '') {
                    continue;
                }
                $addr = Coordinate::stringFromColumnIndex($i + 1) . $last;
                switch ($col['type']) {
                    case 'date':
                        $d = is_numeric($v) ? null : $this->parseDate($v);
                        $ws->setCellValue($addr, $d !== null ? XlDate::PHPToExcel(strtotime($d . ' 12:00:00')) : $v);
                        break;
                    case 'money':
                        $ws->setCellValue($addr, is_numeric($v) ? (float) $v : $this->parseAmount($v));
                        break;
                    case 'code':
                        $ws->setCellValueExplicit($addr, (string) $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                        break;
                    default:
                        $ws->setCellValue($addr, $v);
                }
            }
        }

        // ---- Formato ----
        $ws->getStyle("A{$hr}:{$lastCol}{$hr}")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => '2F3E4E']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDE7F2']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'C5CCD4']]],
        ]);
        $ws->getRowDimension($hr)->setRowHeight(34);

        if ($last > $hr) {
            $first = $hr + 1;
            $ws->getStyle("A{$first}:{$lastCol}{$last}")->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_HAIR)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFD7DCE1'));
            foreach ($cols as $i => $col) {
                $L = Coordinate::stringFromColumnIndex($i + 1);
                $range = "{$L}{$first}:{$L}{$last}";
                $style = $ws->getStyle($range);
                match ($col['type']) {
                    'date'   => $style->getNumberFormat()->setFormatCode('dd/mm/yyyy') && $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER),
                    'money'  => $style->getNumberFormat()->setFormatCode($accounting),
                    'status' => $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER),
                    default  => null,
                };
            }
            // Documentos anulados: solo el texto del estado en gris, sin resaltar la fila
            foreach ($cols as $i => $col) {
                if ($col['type'] === 'status') {
                    $L = Coordinate::stringFromColumnIndex($i + 1);
                    for ($r = $first; $r <= $last; $r++) {
                        if (str_contains($this->norm((string) $ws->getCell("{$L}{$r}")->getValue()), 'ANULAD')) {
                            $ws->getStyle("{$L}{$r}")->getFont()->getColor()->setRGB('8A9099');
                        }
                    }
                }
            }
        }

        $ws->setAutoFilter("A{$hr}:{$lastCol}" . max($last, $hr));

        // ---- Pie de la matriz: títulos y sumatorias (mismo criterio que el reporte) ----
        $sumTitles = [
            'VENTAS GRAVADAS LOCALES' => 'SubTotal sin IVA',
            'DESCUENTO GENERAL'       => 'Descuentos',
            'DEBITO FISCAL'           => 'IVA 13%',
            'IVA RETENIDO'            => 'IVA retenido',
            'TOTAL DE VENTAS'         => 'Total con impuestos',
        ];
        $foot    = $last + 2;     // fila de títulos
        $footVal = $foot + 1;     // fila de valores
        if ($last > $hr) {
            $first = $hr + 1;
            $nameCol = 'A';
            $letters = [];
            foreach ($cols as $i => $col) {
                $L = Coordinate::stringFromColumnIndex($i + 1);
                if ($col['label'] === 'NOMBRE RAZÓN SOCIAL O DENOMINACIÓN') {
                    $nameCol = $L;
                }
                if (isset($sumTitles[$col['label']])) {
                    $letters[$col['label']] = $L;
                    $ws->setCellValue("{$L}{$foot}", $sumTitles[$col['label']]);
                    $ws->setCellValue("{$L}{$footVal}", round($sums[$col['label']], 2));
                    $ws->getStyle("{$L}{$footVal}")->getNumberFormat()->setFormatCode($accounting);
                    $ws->getStyle("{$L}{$foot}")->applyFromArray([
                        'font'      => ['bold' => true, 'color' => ['rgb' => '2F3E4E']],
                        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDE7F2']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
                        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'C5CCD4']]],
                    ]);
                    $ws->getStyle("{$L}{$footVal}")->applyFromArray([
                        'font'    => ['bold' => true],
                        'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F7F8FA']],
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'C5CCD4']]],
                    ]);
                }
            }
            $ws->setCellValue("{$nameCol}{$foot}", 'RESUMEN');
            $ws->setCellValue("{$nameCol}{$footVal}", 'TOTALES');
            $ws->getStyle("{$nameCol}{$foot}:{$nameCol}{$footVal}")->applyFromArray([
                'font'      => ['bold' => true, 'color' => ['rgb' => '2F3E4E']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            ]);
        }
        // Cálculos debajo de "SubTotal sin IVA": Total sin IVA y Total con IVA
        $endRow = $footVal;
        if ($last > $hr && isset($letters['VENTAS GRAVADAS LOCALES'], $letters['DESCUENTO GENERAL'], $letters['DEBITO FISCAL'])) {
            $C = $letters['VENTAS GRAVADAS LOCALES'];
            $D = $letters['DESCUENTO GENERAL'];
            $V = $letters['DEBITO FISCAL'];
            $t1 = $footVal + 2;   // título "Total sin IVA"
            $v1 = $t1 + 1;
            $t2 = $v1 + 1;        // título "Total con IVA"
            $v2 = $t2 + 1;
            $ws->setCellValue("{$C}{$t1}", 'Total sin IVA');
            $ws->setCellValue("{$C}{$v1}", "={$C}{$footVal}-{$D}{$footVal}");        // subtotal − descuentos
            $ws->setCellValue("{$C}{$t2}", 'Total con IVA');
            $ws->setCellValue("{$C}{$v2}", "={$C}{$v1}+{$V}{$footVal}");              // total sin IVA + IVA 13%
            foreach ([$t1, $t2] as $r) {
                $ws->getStyle("{$C}{$r}")->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => '2F3E4E']],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDE7F2']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'C5CCD4']]],
                ]);
            }
            foreach ([$v1, $v2] as $r) {
                $ws->getStyle("{$C}{$r}")->applyFromArray([
                    'font'    => ['bold' => true],
                    'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F7F8FA']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'C5CCD4']]],
                ]);
                $ws->getStyle("{$C}{$r}")->getNumberFormat()->setFormatCode($accounting);
            }
            $endRow = $v2;
        }
        $foot = $endRow;

        // Cursor: 6 filas abajo y 2 columnas a la derecha del título "Total con impuestos"; la vista se acomoda
        // para que el resumen quede visible al entrar a esta hoja.
        if (isset($letters['TOTAL DE VENTAS'], $letters['VENTAS GRAVADAS LOCALES'])) {
            $titleRow = $footVal - 1;
            $selCol   = Coordinate::stringFromColumnIndex(Coordinate::columnIndexFromString($letters['TOTAL DE VENTAS']) + 2);
            $selRow   = $titleRow + 6;
            $ws->setSelectedCell($selCol . $selRow);
            $ws->setTopLeftCell($letters['VENTAS GRAVADAS LOCALES'] . max(1, $selRow - 22));
        } else {
            $ws->setTopLeftCell('A' . max(1, $foot - 22));
            $ws->setSelectedCell('A' . $foot);
        }
    }

    // ------------------------------------------------------------------
    // Hoja "Reporte Gerencial"
    // ------------------------------------------------------------------

    private function buildReport(Spreadsheet $book, array $rows, array $institutional): void
    {
        if ($existing = $book->getSheetByName(self::SHEET_NAME)) {
            $book->removeSheetByIndex($book->getIndex($existing));
        }
        $sheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($book, self::SHEET_NAME);
        $book->addSheet($sheet);

        // Días encontrados (ventas vigentes), del más reciente al más antiguo
        $days = [];
        foreach ($rows as $r) {
            if (!$r['void'] && $r['date'] !== null) {
                $days[$r['date']] = true;
            }
        }
        $days = array_keys($days);
        rsort($days);

        // Ventas por cliente y día (sin anulados)
        $clients = [];
        foreach ($rows as $r) {
            if ($r['void'] || $r['date'] === null) {
                continue;
            }
            $c = &$clients[$r['key']];
            $c ??= ['name' => $r['name'], 'total' => 0.0, 'days' => []];
            $c['total'] += $r['amount'];
            $c['days'][$r['date']] = ($c['days'][$r['date']] ?? 0) + $r['amount'];
            unset($c);
        }
        $inst = $priv = [];
        foreach ($clients as $key => $c) {
            if (isset($institutional[$key])) {
                $inst[] = $c;
            } else {
                $priv[] = $c;
            }
        }
        $byTotal = fn ($a, $b) => $b['total'] <=> $a['total'];
        usort($inst, $byTotal);
        usort($priv, $byTotal);

        $lastCol = Coordinate::stringFromColumnIndex(2 + max(1, count($days)));
        $money   = '_("$"* #,##0.00_);_("$"* \(#,##0.00\);_("$"* "-"??_);_(@_)';
        $r       = 1;

        $grand = array_fill(0, count($days) + 1, 0.0); // [total, día1, día2…]

        $table = function (string $title, string $totalLabel, string $emptyMsg, array $list, string $color) use ($sheet, $days, &$r, &$grand, $lastCol, $money) {
            $sheet->setCellValue("A{$r}", $title);
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '2F3E4E']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
            ]);
            $r++;

            // Encabezado
            $headers = array_merge(['NOMBRE RAZÓN SOCIAL O DENOMINACIÓN', 'TOTAL'], array_map(fn ($d) => $this->dayLabel($d), $days));
            $sheet->fromArray($headers, null, "A{$r}");
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                'font'      => ['bold' => true],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F4F8']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D0D5DB']]],
            ]);
            $headRow = $r;
            $r++;

            if (!$list) {
                $sheet->setCellValue("A{$r}", $emptyMsg);
                $sheet->getStyle("A{$r}")->getFont()->setItalic(true);
                $r += 2;
                return;
            }

            $first = $r;
            $sum   = array_fill(0, count($days) + 1, 0.0);
            foreach ($list as $c) {
                $line = [$c['name'], round($c['total'], 2)];
                $sum[0] += $c['total'];
                foreach ($days as $i => $d) {
                    $v = round($c['days'][$d] ?? 0, 2);
                    $line[] = $v;
                    $sum[$i + 1] += $v;
                }
                $sheet->fromArray($line, null, "A{$r}");
                $r++;
            }
            $last = $r - 1;

            // Total de la tabla
            $sheet->setCellValue("A{$r}", $totalLabel);
            foreach ($sum as $i => $v) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex(2 + $i) . $r, round($v, 2));
                $grand[$i] += $v;
            }
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                'font'    => ['bold' => true],
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F7F8FA']],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'B8BFC7']]],
            ]);
            $sheet->getStyle("B{$first}:{$lastCol}{$r}")->getNumberFormat()->setFormatCode($money);
            $sheet->getStyle("A{$first}:{$lastCol}{$last}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFD7DCE1'));
            $sheet->getStyle("B{$first}:B{$last}")->getFont()->setBold(true);
            $r += 2;
        };

        $table('VENTAS INSTITUCIONALES', 'Total Institucional', 'No hay ventas para clientes Institucionales.', $inst, 'DDE7F2');
        $table('VENTAS PRIVADAS', 'Total venta privada', 'No hay ventas para clientes Privados.', $priv, 'E6E9ED');

        // Total general
        $sheet->setCellValue("A{$r}", 'Total general');
        $sheet->setCellValue("B{$r}", round($grand[0], 2));   // solo el gran total (institucional + privadas)
        $sheet->getStyle("A{$r}:B{$r}")->applyFromArray([
            'font'    => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '1E5C3A']],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E6F2EA']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'B7D3C2']]],
        ]);
        $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode($money);

        $sheet->getColumnDimension('A')->setWidth(58);
        for ($i = 2; $i <= 2 + count($days); $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth($i === 2 ? 16 : 14);
        }
        $sheet->setShowGridlines(false);
    }

    /** Hoja "Resumen": entregas en proceso, sin orden de compra (notas de envío pendientes). */
    private function buildSummary(Spreadsheet $book, array $notes): void
    {
        if ($existing = $book->getSheetByName('Resumen')) {
            $book->removeSheetByIndex($book->getIndex($existing));
        }
        $sheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($book, 'Resumen');
        $book->addSheet($sheet);

        $accounting = '_("$"* #,##0.00_);_("$"* \(#,##0.00\);_("$"* "-"??_);_(@_)';
        $line       = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'C5CCD4']];

        $sheet->setCellValue('A1', 'ENTREGAS EN PROCESO, SIN ORDEN DE COMPRA');
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '2F3E4E']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDE7F2']],
        ]);

        $sheet->fromArray(['DESCRIPCIÓN', 'NOTA DE ENVÍO', 'TOTAL', 'OBSERVACIÓN'], null, 'A2');
        $sheet->getStyle('A2:D2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => '2F3E4E']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F4F8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => $line],
        ]);

        $r     = 3;
        $total = 0.0;
        foreach ($notes as $n) {
            $sheet->setCellValueExplicit("B{$r}", DeliveryNoteModel::label($n), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("A{$r}", $n->description);
            $sheet->setCellValue("C{$r}", (float) $n->total);
            $sheet->setCellValue("D{$r}", (string) ($n->observation ?? ''));
            $total += (float) $n->total;
            $r++;
        }

        if (!$notes) {
            $sheet->setCellValue("A{$r}", 'No hay entregas en proceso.');
            $sheet->getStyle("A{$r}")->getFont()->setItalic(true);
            $r++;
        } else {
            $sheet->getStyle('A3:D' . ($r - 1))->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_HAIR)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFD7DCE1'));
            $sheet->getStyle('B3:B' . ($r - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->setCellValue("A{$r}", 'TOTAL PENDIENTE');
        $sheet->setCellValue("C{$r}", round($total, 2));
        $sheet->getStyle("A{$r}:D{$r}")->applyFromArray([
            'font'    => ['bold' => true],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F7F8FA']],
            'borders' => ['allBorders' => $line],
        ]);
        $sheet->getStyle("C3:C{$r}")->getNumberFormat()->setFormatCode($accounting);

        $sheet->getColumnDimension('A')->setWidth(52);
        $sheet->getColumnDimension('B')->setWidth(24);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(44);
        $sheet->setShowGridlines(false);
    }

    private function dayLabel(string $ymd): string
    {
        [$y, $m, $d] = explode('-', $ymd);
        return $d . '-' . self::MONTHS[(int) $m - 1] . '-' . $y;
    }

    // ------------------------------------------------------------------
    // Utilidades
    // ------------------------------------------------------------------

    private function tmpDir(): string
    {
        $dir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'excel_tmp' . DIRECTORY_SEPARATOR;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /** Borra archivos temporales de más de 3 horas. */
    private function cleanOld(string $dir): void
    {
        foreach (glob($dir . '*') ?: [] as $f) {
            if (is_file($f) && filemtime($f) < time() - 10800) {
                @unlink($f);
            }
        }
    }

    private function jsonError(string $message, int $code = 422)
    {
        return $this->response->setStatusCode($code)->setJSON(['status' => 'error', 'message' => $message]);
    }
}

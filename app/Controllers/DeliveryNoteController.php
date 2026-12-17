<?php

namespace App\Controllers;

use App\Libraries\CsvHelper;
use App\Models\DeliveryNoteModel;

/** Notas de envío pendientes (entregas en proceso, sin orden de compra). */
class DeliveryNoteController extends BaseController
{
    protected DeliveryNoteModel $notes;

    public function __construct()
    {
        $this->notes = new DeliveryNoteModel();
    }

    /** Descarga las notas de envío pendientes en CSV. */
    public function export()
    {
        $chk = requerirPermiso('ver_reporte_excel');
        if ($chk !== true) {
            return $chk;
        }

        $rows = array_map(fn ($n) => [
            $n->description, $n->note_number, $n->issue_date, number_format((float) $n->total, 2, '.', ''), (string) ($n->observation ?? ''),
        ], $this->notes->pending());
        $csv = CsvHelper::build(['Descripción', 'Nota de envío', 'Fecha de emisión', 'Total', 'Observación'], $rows);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="notas_de_envio_' . date('Ymd') . '.csv"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($csv);
    }

    /**
     * Carga notas de envío desde un CSV con las columnas: descripción, nota de envío, fecha de emisión,
     * total y observación (con o sin encabezado). Si ya existe una nota con el mismo número y fecha, se omite.
     */
    public function import()
    {
        if (!tienePermiso('ver_reporte_excel')) {
            return $this->jsonError('No tienes permiso para esta acción.', 403);
        }

        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid() || $file->getSize() > 2 * 1024 * 1024) {
            return $this->jsonError('Selecciona un archivo CSV válido (máximo 2 MB).');
        }

        $rows = CsvHelper::read($file->getTempName());
        if (!$rows) {
            return $this->jsonError('El archivo está vacío.');
        }

        // Columnas: por encabezado si lo hay; si no, en el orden de la plantilla
        $map = ['description' => 0, 'number' => 1, 'date' => 2, 'total' => 3, 'observation' => 4];
        $hdr = array_map([CsvHelper::class, 'norm'], $rows[0]);
        $has = fn ($needle) => array_keys(array_filter($hdr, fn ($h) => str_contains($h, $needle)));
        if ($has('DESCRIP') || $has('FECHA') || $has('TOTAL')) {
            array_shift($rows);
            $find = fn (array $needles, int $fallback) => (function () use ($has, $needles, $fallback) {
                foreach ($needles as $n) {
                    if ($c = $has($n)) {
                        return $c[0];
                    }
                }
                return $fallback;
            })();
            $map = [
                'description' => $find(['DESCRIP'], 0),
                'number'      => $find(['ENVIO', 'NUMERO', 'NOTA'], 1),
                'date'        => $find(['FECHA'], 2),
                'total'       => $find(['TOTAL', 'MONTO'], 3),
                'observation' => $find(['OBSERV'], 4),
            ];
        }

        $existing = [];
        foreach ($this->notes->findAll() as $n) {
            $existing[mb_strtolower($n->note_number) . '|' . $n->issue_date] = true;
        }

        $added = $skipped = 0;
        $errors = [];
        $db = \Config\Database::connect();
        $db->transStart();
        foreach ($rows as $i => $r) {
            $line   = $i + 2;
            $desc   = mb_substr(trim((string) ($r[$map['description']] ?? '')), 0, 255);
            $number = mb_substr(trim((string) ($r[$map['number']] ?? '')), 0, 30);
            $date   = CsvHelper::date((string) ($r[$map['date']] ?? ''));
            $totalS = str_replace([',', '$', ' '], '', (string) ($r[$map['total']] ?? ''));
            $obs    = mb_substr(trim((string) ($r[$map['observation']] ?? '')), 0, 255);

            if ($desc === '' || $number === '' || $date === null || $totalS === '' || !is_numeric($totalS)) {
                if (count($errors) < 5) {
                    $errors[] = "Fila {$line}: " . ($desc === '' ? 'falta la descripción' : ($number === '' ? 'falta el número' : ($date === null ? 'fecha no válida' : 'total no válido'))) . '.';
                }
                $skipped++;
                continue;
            }
            $key = mb_strtolower($number) . '|' . $date;
            if (isset($existing[$key])) {
                $skipped++;
                continue;
            }
            $this->notes->insert([
                'description' => $desc, 'note_number' => $number, 'issue_date' => $date,
                'total' => round((float) $totalS, 2), 'observation' => $obs !== '' ? $obs : null,
            ]);
            $existing[$key] = true;
            $added++;
        }
        $db->transComplete();

        registrar_bitacora('Notas de envío importadas', 'Reporte de Excel', "Importación CSV: {$added} agregadas, {$skipped} omitidas.", session()->get('user_id'));

        return $this->response->setJSON([
            'status'  => 'success',
            'added'   => $added,
            'skipped' => $skipped,
            'errors'  => $errors,
            'notes'   => array_map([self::class, 'present'], $this->notes->pending()),
        ]);
    }

    public function save()
    {
        if (!tienePermiso('ver_reporte_excel')) {
            return $this->jsonError('No tienes permiso para esta acción.', 403);
        }

        $id          = (int) $this->request->getPost('id');
        $description = mb_substr(trim((string) $this->request->getPost('description')), 0, 255);
        $number      = mb_substr(trim((string) $this->request->getPost('note_number')), 0, 30);
        $date        = trim((string) $this->request->getPost('issue_date'));
        $observation = mb_substr(trim((string) $this->request->getPost('observation')), 0, 255);
        $totalRaw    = str_replace([',', '$', ' '], '', (string) $this->request->getPost('total'));

        if ($description === '') {
            return $this->jsonError('Escribe la descripción.');
        }
        if ($number === '') {
            return $this->jsonError('Escribe el número de la nota de envío.');
        }
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            return $this->jsonError('La fecha de emisión no es válida.');
        }
        if ($totalRaw === '' || !is_numeric($totalRaw) || (float) $totalRaw < 0) {
            return $this->jsonError('Escribe un total válido.');
        }
        if ($id > 0 && !$this->notes->find($id)) {
            return $this->jsonError('Nota de envío no encontrada.', 404);
        }

        $row = [
            'description' => $description,
            'note_number' => $number,
            'issue_date'  => $date,
            'total'       => round((float) $totalRaw, 2),
            'observation' => $observation !== '' ? $observation : null,
        ];
        if ($id > 0) {
            $this->notes->update($id, $row);
        } else {
            $id = $this->notes->insert($row);
        }

        registrar_bitacora('Nota de envío guardada', 'Reporte de Excel', "Nota de envío #{$id} ({$number}) por $" . number_format($row['total'], 2) . '.', session()->get('user_id'));

        $note = $this->notes->find($id);

        return $this->response->setJSON(['status' => 'success', 'note' => $this->present($note)]);
    }

    public function delete()
    {
        if (!tienePermiso('ver_reporte_excel')) {
            return $this->jsonError('No tienes permiso para esta acción.', 403);
        }

        $id   = (int) $this->request->getPost('id');
        $note = $id > 0 ? $this->notes->find($id) : null;
        if (!$note) {
            return $this->jsonError('Nota de envío no encontrada.', 404);
        }

        $this->notes->delete($id);
        registrar_bitacora('Nota de envío eliminada', 'Reporte de Excel', "Nota de envío #{$id} ({$note->note_number}).", session()->get('user_id'));

        return $this->response->setJSON(['status' => 'success']);
    }

    /** Forma que consume la vista. */
    public static function present($n): array
    {
        return [
            'id'          => (int) $n->id,
            'description' => $n->description,
            'note_number' => $n->note_number,
            'issue_date'  => $n->issue_date,
            'label'       => DeliveryNoteModel::label($n),
            'total'       => (float) $n->total,
            'observation' => (string) ($n->observation ?? ''),
        ];
    }

    private function jsonError(string $message, int $code = 422)
    {
        return $this->response->setStatusCode($code)->setJSON(['status' => 'error', 'message' => $message]);
    }
}

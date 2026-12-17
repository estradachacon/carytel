<?php

namespace App\Controllers;

use App\Models\DeliveryNoteModel;

/** Notas de envío pendientes (entregas en proceso, sin orden de compra). */
class DeliveryNoteController extends BaseController
{
    protected DeliveryNoteModel $notes;

    public function __construct()
    {
        $this->notes = new DeliveryNoteModel();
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

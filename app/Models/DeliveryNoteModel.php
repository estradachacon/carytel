<?php

namespace App\Models;

use CodeIgniter\Model;

class DeliveryNoteModel extends Model
{
    protected $table         = 'delivery_notes';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $returnType    = 'object';
    protected $allowedFields = ['description', 'note_number', 'issue_date', 'total', 'observation'];

    /** "00913 (19/11/2026)": número a 5 dígitos (si es numérico) + fecha de emisión. */
    public static function label($note): string
    {
        $n = (string) $note->note_number;
        if (ctype_digit($n)) {
            $n = str_pad($n, 5, '0', STR_PAD_LEFT);
        }

        return $n . ' (' . date('d/m/Y', strtotime($note->issue_date)) . ')';
    }

    /** Notas pendientes, de la más antigua a la más reciente. */
    public function pending(): array
    {
        return $this->orderBy('issue_date', 'ASC')->orderBy('id', 'ASC')->findAll();
    }
}

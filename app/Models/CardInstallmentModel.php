<?php

namespace App\Models;

use CodeIgniter\Model;

class CardInstallmentModel extends Model
{
    protected $table         = 'card_installments';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $returnType    = 'object';

    protected $allowedFields = [
        'card_id', 'operation_id', 'description', 'purchase_date',
        'total_amount', 'installments', 'paid_before', 'custom_amounts', 'user_id',
    ];

    /**
     * Tasa cero por cargar: lo que falta de las compras a cuotas y todavía no entra a ningún estado de cuenta,
     * por tarjeta. Una cuota ya cargada (su corte ya pasó) deja de contar aquí: pasa a ser parte de lo que se debe pagar.
     *
     * @return array<int, float> card_id => monto
     */
    public function pendingByCard(?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        $rows  = $this->db->table('card_installments p')
            ->select('p.*, c.cut_day')
            ->join('cards c', 'c.id = p.card_id')
            ->where('c.deleted_at', null)
            ->get()->getResult();

        $out = [];
        foreach ($rows as $pl) {
            $cut = (int) ($pl->cut_day ?? 0);
            if ($cut <= 0) {
                continue;
            }
            $custom   = $pl->custom_amounts ? json_decode($pl->custom_amounts, true) : null;
            $lastCut  = \App\Libraries\CardCycle::lastCut($cut, $today);
            $schedule = \App\Libraries\CardCycle::schedule($cut, $pl->purchase_date, (float) $pl->total_amount, (int) $pl->installments, (int) $pl->paid_before, is_array($custom) ? $custom : null);
            foreach ($schedule as $row) {
                if ($row['cut'] > $lastCut) {
                    $out[(int) $pl->card_id] = ($out[(int) $pl->card_id] ?? 0) + $row['amount'];
                }
            }
        }
        return array_map(fn ($v) => round($v, 2), $out);
    }
}

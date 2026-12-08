<?php

namespace App\Models;

use CodeIgniter\Model;

class BankMovementModel extends Model
{
    protected $table         = 'bank_movements';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $returnType    = 'object';

    protected $allowedFields = [
        'operation_id',
        'step',
        'movement_date',
        'from_account_id',
        'from_card_id',
        'from_fund_id',
        'to_account_id',
        'to_card_id',
        'to_fund_id',
        'amount',
        'category',
        'concept',
        'is_fee',
    ];

    /**
     * Saldo de cada cuenta bancaria: lo que entra menos lo que sale
     * (incluye lo movido con sus tarjetas de débito asociadas).
     */
    public function accountBalances(): array
    {
        $sql = "SELECT ba.id, ba.bankname, ba.account_number, ba.type, ba.description, ba.is_active,
                       ba.earns_interest, ba.interest_rate, ba.goal_amount, ba.goal_step, ba.contribution_amount,
                       COALESCE(i.total, 0) - COALESCE(o.total, 0) AS balance
                FROM bank_accounts ba
                LEFT JOIN (SELECT to_account_id AS id, SUM(amount) AS total FROM bank_movements
                           WHERE to_account_id IS NOT NULL GROUP BY to_account_id) i ON i.id = ba.id
                LEFT JOIN (SELECT from_account_id AS id, SUM(amount) AS total FROM bank_movements
                           WHERE from_account_id IS NOT NULL GROUP BY from_account_id) o ON o.id = ba.id
                WHERE ba.deleted_at IS NULL
                ORDER BY ba.bankname, ba.id";

        return $this->db->query($sql)->getResult();
    }

    /**
     * Saldo de cada control (fondo) activo o con saldo, indexado por cuenta.
     * @return array<int, array> bank_account_id => [fund, ...]
     */
    public function fundBalances(): array
    {
        $sql = "SELECT f.id, f.bank_account_id, f.name, f.is_active,
                       COALESCE(i.total, 0) - COALESCE(o.total, 0) AS balance
                FROM account_funds f
                LEFT JOIN (SELECT to_fund_id AS id, SUM(amount) AS total FROM bank_movements
                           WHERE to_fund_id IS NOT NULL GROUP BY to_fund_id) i ON i.id = f.id
                LEFT JOIN (SELECT from_fund_id AS id, SUM(amount) AS total FROM bank_movements
                           WHERE from_fund_id IS NOT NULL GROUP BY from_fund_id) o ON o.id = f.id
                ORDER BY f.bank_account_id, f.id";

        $out = [];
        foreach ($this->db->query($sql)->getResult() as $f) {
            $f->balance = round((float) $f->balance, 2);
            if ((int) $f->is_active === 1 || abs($f->balance) >= 0.005) {
                $out[(int) $f->bank_account_id][] = $f;
            }
        }
        return $out;
    }

    /**
     * Saldo propio de cada tarjeta que no depende de una cuenta (crédito).
     * Negativo = deuda. Los pagos a la tarjeta lo suben, los consumos lo bajan.
     */
    public function cardBalances(): array
    {
        $sql = "SELECT c.id, c.bank_name, c.card_name, c.card_type, c.card_class, c.card_number, c.bank_account_id,
                       ba.bankname AS account_bank, ba.account_number AS account_number,
                       COALESCE(i.total, 0) - COALESCE(o.total, 0) AS balance
                FROM cards c
                LEFT JOIN bank_accounts ba ON ba.id = c.bank_account_id
                LEFT JOIN (SELECT to_card_id AS id, SUM(amount) AS total FROM bank_movements
                           WHERE to_card_id IS NOT NULL AND to_account_id IS NULL GROUP BY to_card_id) i ON i.id = c.id
                LEFT JOIN (SELECT from_card_id AS id, SUM(amount) AS total FROM bank_movements
                           WHERE from_card_id IS NOT NULL AND from_account_id IS NULL GROUP BY from_card_id) o ON o.id = c.id
                WHERE c.deleted_at IS NULL
                ORDER BY c.card_type, c.bank_name, c.id";

        return $this->db->query($sql)->getResult();
    }
}

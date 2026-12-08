<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Permite asociar una tarjeta (normalmente de débito) a una cuenta bancaria.
 * Los movimientos hechos con una tarjeta de débito afectan el saldo de su cuenta.
 */
class AddBankAccountToCards extends Migration
{
    public function up()
    {
        $this->forge->addColumn('cards', [
            'bank_account_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'card_class',
            ],
        ]);

        $this->db->query('ALTER TABLE cards ADD INDEX idx_cards_bank_account (bank_account_id)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE cards DROP INDEX idx_cards_bank_account');
        $this->forge->dropColumn('cards', ['bank_account_id']);
    }
}

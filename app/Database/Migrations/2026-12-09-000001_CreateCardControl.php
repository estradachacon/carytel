<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Control de tarjetas de crédito: límite, día de corte, día de pago y compras a cuotas tasa cero.
 */
class CreateCardControl extends Migration
{
    public function up()
    {
        $this->forge->addColumn('cards', [
            'credit_limit' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true, 'after' => 'bank_account_id'],
            'cut_day'      => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true, 'null' => true, 'after' => 'credit_limit'],
            'pay_day'      => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true, 'null' => true, 'after' => 'cut_day'],
        ]);

        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'card_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'operation_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'description'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'purchase_date'   => ['type' => 'DATE'],
            'total_amount'    => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'installments'    => ['type' => 'SMALLINT', 'constraint' => 4, 'unsigned' => true],
            'paid_before'     => ['type' => 'SMALLINT', 'constraint' => 4, 'unsigned' => true, 'default' => 0],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('card_id');
        $this->forge->addKey('operation_id');
        $this->forge->createTable('card_installments', true);
    }

    public function down()
    {
        $this->forge->dropTable('card_installments', true);
        $this->forge->dropColumn('cards', ['credit_limit', 'cut_day', 'pay_day']);
    }
}

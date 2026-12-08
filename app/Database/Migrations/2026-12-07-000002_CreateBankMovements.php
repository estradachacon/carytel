<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Registros bancarios.
 *
 * bank_operations : una operación (ingreso, gasto, transferencia o recorrido de varios pasos).
 * bank_movements  : cada paso de la operación. Un paso mueve dinero de un origen a un destino:
 *   - origen NULL  (sin from_*)  => entra dinero externo (ingreso)
 *   - destino NULL (sin to_*)    => sale dinero del sistema (gasto)
 *   - ambos                      => transferencia entre cuentas / tarjetas
 * Si el paso usa una tarjeta de débito se guarda la tarjeta (from_card_id / to_card_id)
 * y también la cuenta asociada (from_account_id / to_account_id), que es la que cambia de saldo.
 */
class CreateBankMovements extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'operation_date' => ['type' => 'DATE'],
            'kind'           => ['type' => 'VARCHAR', 'constraint' => 20], // ingreso | gasto | transferencia | multiple
            'description'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'total_amount'   => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('operation_date');
        $this->forge->createTable('bank_operations');

        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'operation_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'step'            => ['type' => 'INT', 'constraint' => 5, 'default' => 1],
            'movement_date'   => ['type' => 'DATE'],
            'from_account_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'from_card_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'to_account_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'to_card_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'amount'          => ['type' => 'DECIMAL', 'constraint' => '14,2'],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'concept'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_fee'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('operation_id');
        $this->forge->addKey('from_account_id');
        $this->forge->addKey('to_account_id');
        $this->forge->addKey('from_card_id');
        $this->forge->addKey('to_card_id');
        $this->forge->addKey('movement_date');
        $this->forge->addForeignKey('operation_id', 'bank_operations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('bank_movements');
    }

    public function down()
    {
        $this->forge->dropTable('bank_movements', true);
        $this->forge->dropTable('bank_operations', true);
    }
}

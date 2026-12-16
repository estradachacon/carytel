<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Recibos de dinero que se entregan a los clientes. La numeración se reinicia cada año:
 * el número es único por (year, number) y el año sale de la fecha del recibo.
 */
class CreateReceipts extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'year'         => ['type' => 'SMALLINT', 'constraint' => 4, 'unsigned' => true],
            'number'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'receipt_date' => ['type' => 'DATE'],
            'client_name'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'total'        => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'voided_at'    => ['type' => 'DATETIME', 'null' => true],
            'void_reason'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['year', 'number']);
        $this->forge->addKey('receipt_date');
        $this->forge->addKey('client_name');
        $this->forge->createTable('receipts', true);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'receipt_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'line_no'    => ['type' => 'SMALLINT', 'constraint' => 4, 'unsigned' => true, 'default' => 1],
            'quantity'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 1],
            'concept'    => ['type' => 'VARCHAR', 'constraint' => 255],
            'unit_price' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'subtotal'   => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('receipt_id');
        $this->forge->createTable('receipt_items', true);
    }

    public function down()
    {
        $this->forge->dropTable('receipt_items', true);
        $this->forge->dropTable('receipts', true);
    }
}

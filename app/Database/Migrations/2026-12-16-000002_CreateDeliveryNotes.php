<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Notas de envío pendientes ("entregas en proceso, sin orden de compra"): registro temporal. */
class CreateDeliveryNotes extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255],
            'note_number' => ['type' => 'VARCHAR', 'constraint' => 30],
            'issue_date'  => ['type' => 'DATE'],
            'total'       => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0],
            'observation' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('issue_date');
        $this->forge->createTable('delivery_notes', true);
    }

    public function down()
    {
        $this->forge->dropTable('delivery_notes', true);
    }
}

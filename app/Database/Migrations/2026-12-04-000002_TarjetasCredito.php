<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class TarjetasCredito extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'bank_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],

            'card_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],

            'propietary' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            
            'card_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            
            'card_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            
            'card_valid' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            
            'card_sec' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],

            'created_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
            ],

            'updated_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
            ],

            'deleted_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->createTable('cards');
    }

    public function down()
    {
        $this->forge->dropTable('cards');
    }
}

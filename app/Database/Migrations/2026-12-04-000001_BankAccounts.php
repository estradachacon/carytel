<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BankAccounts extends Migration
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

            'bankname' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],

            'account_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            
            'type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],

            'description' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],

            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1, // 1 = Activo, 0 = Inactivo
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
        $this->forge->createTable('bank_accounts');
    }

    public function down()
    {
        $this->forge->dropTable('bank_accounts');
    }
}

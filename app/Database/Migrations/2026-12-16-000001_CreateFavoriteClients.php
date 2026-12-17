<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Clientes institucionales "favoritos": solo se guarda el nombre (independiente del resto del sistema). */
class CreateFavoriteClients extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('name');
        $this->forge->createTable('favorite_clients', true);
    }

    public function down()
    {
        $this->forge->dropTable('favorite_clients', true);
    }
}

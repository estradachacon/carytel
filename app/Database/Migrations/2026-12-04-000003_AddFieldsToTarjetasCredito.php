<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFieldsToBackups extends Migration
{
    public function up()
    {
        $this->forge->addColumn('cards', [
            'card_class' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('cards', ['card_class']);
    }
}

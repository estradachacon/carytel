<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Titular de la cuenta bancaria (se usa al copiar los datos de la cuenta). */
class AddHolderNameToBankAccounts extends Migration
{
    public function up()
    {
        $this->forge->addColumn('bank_accounts', [
            'holder_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'bankname',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('bank_accounts', ['holder_name']);
    }
}

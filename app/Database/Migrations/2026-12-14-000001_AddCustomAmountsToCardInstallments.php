<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Montos de cuota a criterio (JSON, solo las cuotas que aún faltan): el banco puede redondear
 * distinto (27.92, 27.92, 27.92 y 27.88) que una división exacta.
 */
class AddCustomAmountsToCardInstallments extends Migration
{
    public function up()
    {
        $this->forge->addColumn('card_installments', [
            'custom_amounts' => ['type' => 'TEXT', 'null' => true, 'after' => 'paid_before'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('card_installments', 'custom_amounts');
    }
}

<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Controles (fondos) dentro de cada cuenta, intereses diarios y metas de ahorro.
 *
 * - account_funds: controles de una cuenta. El dinero de la cuenta que no está en
 *   ningún control se muestra como "Sin asignar".
 * - bank_movements.from_fund_id / to_fund_id: control afectado en cada lado del paso.
 * - bank_accounts: configuración de interés (tasa anual, cálculo diario) y meta de ahorro.
 */
class AddFundsInterestGoals extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'bank_account_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 100],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('bank_account_id');
        $this->forge->createTable('account_funds');

        $this->forge->addColumn('bank_movements', [
            'from_fund_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'from_card_id'],
            'to_fund_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'to_card_id'],
        ]);
        $this->db->query('ALTER TABLE bank_movements ADD INDEX idx_bm_from_fund (from_fund_id), ADD INDEX idx_bm_to_fund (to_fund_id)');

        $this->forge->addColumn('bank_accounts', [
            'earns_interest'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'interest_rate'       => ['type' => 'DECIMAL', 'constraint' => '6,3', 'null' => true], // % anual
            'goal_amount'         => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true],
            'goal_step'           => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true],
            'contribution_amount' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true], // aporte por quincena
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('bank_accounts', ['earns_interest', 'interest_rate', 'goal_amount', 'goal_step', 'contribution_amount']);
        $this->db->query('ALTER TABLE bank_movements DROP INDEX idx_bm_from_fund, DROP INDEX idx_bm_to_fund');
        $this->forge->dropColumn('bank_movements', ['from_fund_id', 'to_fund_id']);
        $this->forge->dropTable('account_funds', true);
    }
}

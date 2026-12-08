<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Cálculo de interés diario capitalizado mensualmente y proyección de metas de ahorro.
 *
 * Regla de interés (como lo hace la sociedad de ahorro):
 *   interés del día = saldo al cierre del día × (tasa anual / 100) / 365
 *   Se acumula todo el mes y se capitaliza con fecha del último día del mes
 *   (se acredita el día 1 del mes siguiente).
 *
 * El interés NO se registra solo: aquí solo se calcula. Los ingresos registrados
 * con la categoría "Intereses" se reconocen como capitalizaciones; no cuentan en
 * la base del mismo día en que se acreditan (sí desde el día siguiente).
 */
class SavingsCalculator
{
    public const INTEREST_CATEGORY = 'Intereses';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    /** Saldo de la cuenta antes de una fecha (movimientos con fecha < $date). */
    public function balanceBefore(int $accountId, string $date): float
    {
        $row = $this->db->query(
            'SELECT COALESCE(SUM(CASE WHEN to_account_id = ? THEN amount ELSE 0 END), 0)
                  - COALESCE(SUM(CASE WHEN from_account_id = ? THEN amount ELSE 0 END), 0) AS bal
             FROM bank_movements
             WHERE movement_date < ? AND (to_account_id = ? OR from_account_id = ?)',
            [$accountId, $accountId, $date, $accountId, $accountId]
        )->getRow();

        return (float) ($row->bal ?? 0);
    }

    /**
     * Movimiento neto por fecha, separando las capitalizaciones de interés.
     * @return array<string, array{net: float, interest: float}>
     */
    private function dailyNet(int $accountId, string $from, string $to): array
    {
        $rows = $this->db->query(
            'SELECT movement_date AS d,
                    SUM(CASE WHEN to_account_id = ? AND from_account_id IS NULL AND from_card_id IS NULL AND category = ?
                             THEN amount ELSE 0 END) AS interest,
                    SUM(CASE WHEN to_account_id = ? THEN amount ELSE 0 END)
                  - SUM(CASE WHEN from_account_id = ? THEN amount ELSE 0 END) AS net
             FROM bank_movements
             WHERE movement_date BETWEEN ? AND ? AND (to_account_id = ? OR from_account_id = ?)
             GROUP BY movement_date',
            [$accountId, self::INTEREST_CATEGORY, $accountId, $accountId, $from, $to, $accountId, $accountId]
        )->getResult();

        $out = [];
        foreach ($rows as $r) {
            $out[$r->d] = ['net' => (float) $r->net - (float) $r->interest, 'interest' => (float) $r->interest];
        }
        return $out;
    }

    /**
     * Interés de un mes (YYYY-MM) día por día.
     *
     * @return array{
     *   month: string, first: string, last: string, rate: float,
     *   days: list<array{date: string, balance: float, interest: float, future: bool}>,
     *   accrued: float, projected: float, closed: bool, registered: float|null
     * }
     */
    public function month(int $accountId, float $rate, string $ym, ?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        $first = $ym . '-01';
        $last  = date('Y-m-t', strtotime($first));
        $net   = $this->dailyNet($accountId, $first, $last);
        $bal   = $this->balanceBefore($accountId, $first);
        $daily = $rate / 100 / 365;

        $days = [];
        $accrued = 0.0;
        $total   = 0.0;
        for ($t = strtotime($first); $t <= strtotime($last); $t += 86400) {
            $d    = date('Y-m-d', $t);
            $bal += $net[$d]['net'] ?? 0;
            $int  = $bal > 0 ? $bal * $daily : 0.0;
            $total += $int;
            if ($d <= $today) {
                $accrued += $int;
            }
            $days[] = ['date' => $d, 'balance' => round($bal, 2), 'interest' => $int, 'future' => $d > $today];
            $bal += $net[$d]['interest'] ?? 0; // la capitalización cuenta desde el día siguiente
        }

        // Capitalización registrada para este mes: fechada el último día o el primero del mes siguiente
        $nextFirst  = date('Y-m-d', strtotime($last . ' +1 day'));
        $registered = $this->db->query(
            'SELECT SUM(amount) AS total FROM bank_movements
             WHERE to_account_id = ? AND from_account_id IS NULL AND from_card_id IS NULL
               AND category = ? AND movement_date IN (?, ?)',
            [$accountId, self::INTEREST_CATEGORY, $last, $nextFirst]
        )->getRow()->total;

        return [
            'month'      => $ym,
            'first'      => $first,
            'last'       => $last,
            'rate'       => $rate,
            'days'       => $days,
            'accrued'    => round($accrued, 2),
            'projected'  => round($total, 2),
            'closed'     => $last < $today,
            'registered' => $registered !== null ? (float) $registered : null,
        ];
    }

    /**
     * Proyección de metas por escalones (p. ej. cada 10,000 hasta 80,000).
     * Simula día a día desde mañana: aporte cada quincena (día 15 y último día del mes),
     * interés diario y capitalización el último día de cada mes.
     *
     * @param float $startBalance   saldo actual (incluye interés pendiente de registrar si aplica)
     * @param float $accruedToday   interés del mes en curso acumulado hasta hoy (aún sin capitalizar)
     * @return list<array{amount: float, reached: bool, date: ?string, quincenas: ?int, months: ?float}>
     */
    public function projectGoal(float $startBalance, float $rate, float $contribution, float $step, float $goal, float $accruedToday = 0.0, ?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');

        $milestones = [];
        if ($step > 0) {
            for ($m = $step; $m < $goal - 0.005; $m += $step) {
                $milestones[] = round($m, 2);
            }
        }
        $milestones[] = round($goal, 2);

        $result = [];
        $pending = [];
        foreach ($milestones as $m) {
            $reached = $startBalance >= $m;
            $result[(string) $m] = ['amount' => $m, 'reached' => $reached, 'date' => $reached ? null : null, 'quincenas' => $reached ? 0 : null, 'months' => $reached ? 0.0 : null];
            if (!$reached) {
                $pending[] = $m;
            }
        }

        if ($pending && ($contribution > 0 || $rate > 0) && $startBalance + $contribution > 0) {
            $bal   = $startBalance;
            $acc   = $accruedToday;
            $daily = $rate / 100 / 365;
            $q     = 0;
            $t     = strtotime($today);
            $limit = strtotime($today . ' +60 years');

            while ($pending && $t < $limit) {
                $t  += 86400;
                $d   = (int) date('j', $t);
                $end = $d === (int) date('t', $t);

                if ($d === 15 || $end) {
                    $bal += $contribution;
                    $q++;
                }
                if ($bal > 0) {
                    $acc += $bal * $daily;
                }
                if ($end) {
                    $bal += round($acc, 2);
                    $acc  = 0.0;
                }

                while ($pending && $bal >= $pending[0]) {
                    $m = array_shift($pending);
                    $result[(string) $m]['date']      = date('Y-m-d', $t);
                    $result[(string) $m]['quincenas'] = $q;
                    $result[(string) $m]['months']    = round(($t - strtotime($today)) / 86400 / 30.4375, 1);
                }
            }
        }

        return array_values($result);
    }
}

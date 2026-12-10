<?php

namespace App\Controllers;

use App\Libraries\SavingsCalculator;
use App\Models\BankMovementModel;

class DashboardController extends BaseController
{
    public function index()
    {
        $data = ['finance' => null];

        if (tienePermiso('ver_movimientos_bancarios')) {
            $data['finance'] = $this->financeData();
        }

        return view('menuinicio', $data);
    }

    /** Resumen de cuentas para el panel principal. */
    private function financeData(): array
    {
        $db    = \Config\Database::connect();
        $model = new BankMovementModel();
        $calc  = new SavingsCalculator();
        $today = date('Y-m-d');

        // ── Saldos ────────────────────────────────────────────────────
        $accounts = $model->accountBalances();
        $funds    = $model->fundBalances();
        $cards    = $model->cardBalances();

        $total = 0.0;
        $fundSlices = [];      // reparto del dinero en controles
        $accountRows = [];
        foreach ($accounts as $a) {
            $a->balance = round((float) $a->balance, 2);
            $total += $a->balance;

            $inFunds = 0.0;
            foreach ($funds[(int) $a->id] ?? [] as $f) {
                if ($f->balance > 0.004) {
                    $fundSlices[] = ['label' => $f->name, 'value' => $f->balance];
                }
                $inFunds += $f->balance;
            }
            $loose = round($a->balance - $inFunds, 2);
            if (!empty($funds[(int) $a->id]) && $loose > 0.004) {
                $fundSlices[] = ['label' => 'Sin asignar', 'value' => $loose];
            }

            if ((int) $a->is_active === 1 || abs($a->balance) >= 0.005) {
                $accountRows[] = $a;
            }
        }

        $debt = 0.0;
        $creditCards = 0;
        foreach ($cards as $c) {
            if ($c->card_type === 'credito') {
                $creditCards++;
                if ((float) $c->balance < 0) {
                    $debt += -(float) $c->balance;
                }
            }
        }

        // ── Ingresos / gastos por mes (últimos 6) ────────────────────
        $first = date('Y-m-01', strtotime('-5 months'));
        $rows  = $db->query(
            "SELECT DATE_FORMAT(movement_date, '%Y-%m') AS ym,
                    SUM(CASE WHEN from_account_id IS NULL AND from_card_id IS NULL THEN amount ELSE 0 END) AS income,
                    SUM(CASE WHEN to_account_id IS NULL AND to_card_id IS NULL THEN amount ELSE 0 END) AS expense
             FROM bank_movements
             WHERE movement_date >= ?
             GROUP BY ym",
            [$first]
        )->getResult();
        $byMonth = [];
        foreach ($rows as $r) {
            $byMonth[$r->ym] = [(float) $r->income, (float) $r->expense];
        }

        $meses  = [1 => 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $series = ['labels' => [], 'income' => [], 'expense' => []];
        for ($i = 5; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime(date('Y-m-01') . " -{$i} months"));
            $series['labels'][]  = $meses[(int) substr($ym, 5, 2)];
            $series['income'][]  = round($byMonth[$ym][0] ?? 0, 2);
            $series['expense'][] = round($byMonth[$ym][1] ?? 0, 2);
        }
        $curYm      = date('Y-m');
        $monthIn    = $byMonth[$curYm][0] ?? 0.0;
        $monthOut   = $byMonth[$curYm][1] ?? 0.0;
        $prevYm     = date('Y-m', strtotime(date('Y-m-01') . ' -1 month'));
        $prevOut    = $byMonth[$prevYm][1] ?? 0.0;

        // ── Gastos del mes por categoría ──────────────────────────────
        $cats = $db->query(
            "SELECT COALESCE(NULLIF(TRIM(category), ''), 'Sin categoría') AS cat, SUM(amount) AS total
             FROM bank_movements
             WHERE to_account_id IS NULL AND to_card_id IS NULL AND movement_date BETWEEN ? AND ?
             GROUP BY cat ORDER BY total DESC",
            [date('Y-m-01'), date('Y-m-t')]
        )->getResult();
        $catSlices = [];
        $other = 0.0;
        foreach ($cats as $i => $c) {
            if ($i < 6) {
                $catSlices[] = ['label' => $c->cat, 'value' => round((float) $c->total, 2)];
            } else {
                $other += (float) $c->total;
            }
        }
        if ($other > 0) {
            $catSlices[] = ['label' => 'Otras', 'value' => round($other, 2)];
        }

        // ── Metas e interés ───────────────────────────────────────────
        $goals = [];
        $pendingInterest = [];
        foreach ($accounts as $a) {
            $rate = (int) $a->earns_interest === 1 ? (float) $a->interest_rate : 0.0;

            if ($rate > 0) {
                $prev = $calc->month((int) $a->id, $rate, $prevYm, $today);
                if ($prev['registered'] === null && $prev['projected'] > 0) {
                    $pendingInterest[] = ['account' => $a->bankname, 'amount' => $prev['projected'], 'month' => $meses[(int) substr($prevYm, 5, 2)]];
                }
            }

            if ((float) $a->goal_amount > 0) {
                $mile = $calc->projectGoal(
                    max(0.0, $a->balance),
                    $rate,
                    (float) $a->contribution_amount,
                    (float) $a->goal_step,
                    (float) $a->goal_amount,
                    0.0,
                    $today
                );
                $next = null;
                $final = end($mile) ?: null;
                foreach ($mile as $m) {
                    if (!$m['reached']) {
                        $next = $m;
                        break;
                    }
                }
                $goals[] = [
                    'account' => $a->bankname,
                    'balance' => $a->balance,
                    'goal'    => (float) $a->goal_amount,
                    'pct'     => min(100, round($a->balance / (float) $a->goal_amount * 100, 1)),
                    'next'    => $next,
                    'final'   => $final,
                ];
            }
        }

        // ── Últimos movimientos ───────────────────────────────────────
        $recent = $db->query(
            "SELECT o.id, o.kind, o.operation_date, o.description, o.total_amount,
                    (SELECT m.category FROM bank_movements m WHERE m.operation_id = o.id AND m.is_fee = 0
                     ORDER BY m.step, m.id LIMIT 1) AS category
             FROM bank_operations o
             ORDER BY o.operation_date DESC, o.id DESC
             LIMIT 6"
        )->getResult();

        return [
            'total'           => $total,
            'accountCount'    => count($accounts),
            'accounts'        => $accountRows,
            'debt'            => $debt,
            'creditCards'     => $creditCards,
            'monthIn'         => $monthIn,
            'monthOut'        => $monthOut,
            'prevOut'         => $prevOut,
            'monthLabel'      => $meses[(int) date('n')] . ' ' . date('Y'),
            'series'          => $series,
            'categories'      => $catSlices,
            'fundSlices'      => $fundSlices,
            'goals'           => $goals,
            'pendingInterest' => $pendingInterest,
            'recent'          => $recent,
            'canCreate'       => tienePermiso('registrar_movimiento_bancario'),
        ];
    }
}

<?php

namespace App\Controllers;

use App\Libraries\CardCycle;
use App\Models\AccountFundModel;
use App\Models\BankAccountModel;
use App\Models\BankMovementModel;
use App\Models\BankOperationModel;
use App\Models\CardInstallmentModel;
use App\Models\TarjetasCreditoModel;

/**
 * Control de tarjetas de crédito: gastos, pagos desde cuentas de ahorro, compras a cuotas tasa cero,
 * fechas de corte y de pago. Todo se guarda como operaciones de "Registros bancarios",
 * así los saldos y el historial siempre coinciden.
 */
class CardControlController extends BaseController
{
    private BankOperationModel $operations;
    private BankMovementModel $movements;
    private CardInstallmentModel $plans;
    private TarjetasCreditoModel $cardsModel;

    public function __construct()
    {
        $this->operations = new BankOperationModel();
        $this->movements  = new BankMovementModel();
        $this->plans      = new CardInstallmentModel();
        $this->cardsModel = new TarjetasCreditoModel();
    }

    // ------------------------------------------------------------------
    // Vistas
    // ------------------------------------------------------------------

    public function index()
    {
        $chk = requerirPermiso('ver_movimientos_bancarios');
        if ($chk !== true) {
            return $chk;
        }

        return view('card_control/index', array_merge($this->panelData(date('Y-m-d')), [
            'sources'    => $this->sources(),
            'categories' => $this->categories(),
        ]));
    }

    /** Panel de tarjetas (HTML parcial) para refrescar sin recargar. */
    public function panel()
    {
        if (!tienePermiso('ver_movimientos_bancarios')) {
            return $this->response->setStatusCode(403)->setBody('<div class="alert alert-danger">Sin permiso.</div>');
        }

        return view('card_control/_panel', array_merge($this->panelData(date('Y-m-d')), ['sources' => $this->sources()]));
    }

    /** Exporta a Excel todos los movimientos de una tarjeta. */
    public function export()
    {
        $chk = requerirPermiso('ver_movimientos_bancarios');
        if ($chk !== true) {
            return $chk;
        }

        $id   = (int) $this->request->getGet('card');
        $card = $this->cardsModel->find($id);
        if (!$card) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Tarjeta no encontrada');
        }

        $planOps = [];
        foreach ($this->plans->where('card_id', $id)->findAll() as $pl) {
            if ($pl->operation_id) {
                $planOps[(int) $pl->operation_id] = true;
            }
        }

        $legs = \Config\Database::connect()->table('bank_movements m')
            ->select('m.*, o.description AS op_description')
            ->join('bank_operations o', 'o.id = m.operation_id', 'left')
            ->groupStart()->where('m.from_card_id', $id)->orWhere('m.to_card_id', $id)->groupEnd()
            ->orderBy('m.movement_date', 'ASC')->orderBy('m.id', 'ASC')
            ->get()->getResult();

        $ss    = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Movimientos');
        $sheet->fromArray(['Fecha', 'Tipo', 'Concepto', 'Categoría', 'Cargo', 'Pago', 'Deuda acumulada', 'Operación #'], null, 'A1');

        $r = 2;
        $debt = $charges = $payments = 0.0;
        foreach ($legs as $l) {
            $isPay = (int) $l->to_card_id === $id;
            $amt   = (float) $l->amount;
            $type  = $isPay ? 'Pago' : ($l->is_fee ? 'Comisión' : (isset($planOps[(int) $l->operation_id]) ? 'Compra a cuotas' : 'Compra'));
            if ($isPay) {
                $debt -= $amt;
                $payments += $amt;
            } else {
                $debt += $amt;
                $charges += $amt;
            }
            $sheet->fromArray([
                \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($l->movement_date),
                $type,
                (string) ($l->concept ?: ($l->op_description ?: '')),
                (string) ($l->category ?? ''),
                $isPay ? null : $amt,
                $isPay ? $amt : null,
                round($debt, 2),
                (int) $l->operation_id,
            ], null, 'A' . $r);
            $r++;
        }

        $last = $r - 1;
        $sheet->setCellValue('C' . $r, 'TOTALES');
        $sheet->setCellValue('E' . $r, round($charges, 2));
        $sheet->setCellValue('F' . $r, round($payments, 2));
        $sheet->setCellValue('G' . $r, round($debt, 2));

        $sheet->getStyle('A2:A' . $last)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle('E2:G' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('A1:H1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F4E78']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        $sheet->getStyle('A' . $r . ':H' . $r)->getFont()->setBold(true);
        $sheet->getStyle('A1:H' . $r)->getBorders()->getAllBorders()->setBorderStyle('thin');
        $sheet->setAutoFilter('A1:H' . max($last, 1));
        $sheet->freezePane('A2');
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $name = trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $card->card_name), '_') ?: 'tarjeta';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="tarjeta_' . $name . '_' . date('Y-m-d') . '.xlsx"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save('php://output');
        exit;
    }

    /** Cuentas de ahorro (con sus controles) desde las que se puede pagar. */
    public function sourcesJson()
    {
        return $this->response->setJSON(['status' => 'success', 'sources' => $this->sources()]);
    }

    // ------------------------------------------------------------------
    // Acciones
    // ------------------------------------------------------------------

    public function purchase()
    {
        if (!tienePermiso('registrar_movimiento_bancario')) {
            return $this->fail('No tienes permiso para registrar movimientos bancarios.', 403);
        }

        $p    = $this->request->getJSON(true) ?? $this->request->getPost();
        $card = $this->creditCard((int) ($p['card_id'] ?? 0));
        if (!$card) {
            return $this->fail('Selecciona una tarjeta de crédito.');
        }
        $date = $this->date($p['operation_date'] ?? '');
        if ($date === null) {
            return $this->fail('La fecha no es válida.');
        }
        $amount = $this->money($p['amount'] ?? 0);
        if ($amount <= 0) {
            return $this->fail('El monto debe ser mayor a cero.');
        }
        $category = mb_substr(trim((string) ($p['category'] ?? '')), 0, 80);
        $concept  = mb_substr(trim((string) ($p['concept'] ?? '')), 0, 255);

        $plan = null;
        if (!empty($p['plan']) && is_array($p['plan'])) {
            $n    = (int) ($p['plan']['installments'] ?? 0);
            $paid = max(0, (int) ($p['plan']['paid_before'] ?? 0));
            if ($n < 2 || $n > 72) {
                return $this->fail('Las cuotas deben ser entre 2 y 72.');
            }
            if ($paid >= $n) {
                return $this->fail('Las cuotas ya pagadas deben ser menos que el total de cuotas.');
            }
            if (empty($card->cut_day)) {
                return $this->fail('Configura primero el día de corte de la tarjeta para calcular las cuotas.');
            }
            $plan = ['n' => $n, 'paid' => $paid, 'amounts' => null];

            // Montos de cuota a criterio (una por cada cuota que falta)
            if (isset($p['plan']['amounts']) && is_array($p['plan']['amounts'])) {
                $list = array_values(array_map(fn ($v) => $this->money($v), $p['plan']['amounts']));
                if (count($list) !== $n - $paid) {
                    return $this->fail('Indica el monto de cada una de las ' . ($n - $paid) . ' cuotas.');
                }
                foreach ($list as $v) {
                    if ($v <= 0) {
                        return $this->fail('Cada cuota debe ser mayor a cero.');
                    }
                }
                // Con compra nueva, las cuotas deben sumar exactamente el monto del gasto
                if ($paid === 0 && abs(array_sum($list) - $amount) > 0.005) {
                    return $this->fail('Las cuotas suman $' . number_format(array_sum($list), 2) . ' y el gasto es de $' . number_format($amount, 2) . '. Ajústalas para que coincidan.');
                }
                $plan['amounts'] = $list;
            }
        }

        // Si la compra ya llevaba cuotas pagadas, solo se registra lo que aún se debe y con fecha de hoy
        $recordAmount = $amount;
        $recordDate   = $date;
        if ($plan && $plan['paid'] > 0) {
            $remaining = array_sum(array_column(CardCycle::schedule((int) $card->cut_day, $date, $amount, $plan['n'], $plan['paid'], $plan['amounts']), 'amount'));
            $recordAmount = round($remaining, 2);
            $recordDate   = date('Y-m-d');
        }

        $label = $concept !== '' ? $concept : ($category !== '' ? $category : 'Compra con tarjeta');
        $db    = \Config\Database::connect();
        $db->transStart();

        $opId = $this->operations->insert([
            'operation_date' => $recordDate,
            'kind'           => 'gasto',
            'description'    => $label,
            'total_amount'   => $recordAmount,
            'user_id'        => session()->get('user_id'),
        ]);
        $this->movements->insert([
            'operation_id'    => $opId,
            'step'            => 1,
            'movement_date'   => $recordDate,
            'from_card_id'    => $card->id,
            'amount'          => $recordAmount,
            'category'        => $category !== '' ? $category : null,
            'concept'         => $concept !== '' ? $concept : null,
            'is_fee'          => 0,
        ]);
        if ($plan) {
            $this->plans->insert([
                'card_id'       => $card->id,
                'operation_id'  => $opId,
                'description'   => $label,
                'purchase_date' => $date,
                'total_amount'  => $amount,
                'installments'  => $plan['n'],
                'paid_before'   => $plan['paid'],
                'custom_amounts' => $plan['amounts'] !== null ? json_encode($plan['amounts']) : null,
                'user_id'       => session()->get('user_id'),
            ]);
        }

        $db->transComplete();
        if ($db->transStatus() === false) {
            return $this->fail('No se pudo guardar el gasto.', 500);
        }

        registrar_bitacora(
            $plan ? 'Compra a cuotas registrada' : 'Gasto de tarjeta registrado',
            'Control de tarjetas',
            "Operación #{$opId} en {$card->card_name}: $" . number_format($recordAmount, 2) .
                ($plan ? " en {$plan['n']} cuotas de $" . number_format($amount / $plan['n'], 2) : '') . ".",
            session()->get('user_id')
        );

        return $this->response->setJSON(['status' => 'success', 'message' => $plan ? 'Compra a cuotas registrada.' : 'Gasto registrado.', 'id' => $opId]);
    }

    public function payment()
    {
        if (!tienePermiso('registrar_movimiento_bancario')) {
            return $this->fail('No tienes permiso para registrar movimientos bancarios.', 403);
        }

        $p    = $this->request->getJSON(true) ?? $this->request->getPost();
        $card = $this->creditCard((int) ($p['card_id'] ?? 0));
        if (!$card) {
            return $this->fail('Selecciona una tarjeta de crédito.');
        }
        $date = $this->date($p['operation_date'] ?? '');
        if ($date === null) {
            return $this->fail('La fecha no es válida.');
        }
        $amount = $this->money($p['amount'] ?? 0);
        if ($amount <= 0) {
            return $this->fail('El monto debe ser mayor a cero.');
        }

        $account = (new BankAccountModel())->find((int) ($p['account_id'] ?? 0));
        if (!$account) {
            return $this->fail('Selecciona la cuenta desde la que pagas.');
        }

        // De dónde sale: un solo control (fund_id) o varios (parts = [{fund_id, amount}, ...]) de la misma cuenta
        $fundModel = new AccountFundModel();
        $checkFund = function ($raw) use ($fundModel, $account) {
            if ($raw === '' || $raw === null || $raw === '0' || $raw === 0) {
                return null;
            }
            $fund = ctype_digit((string) $raw) ? $fundModel->find((int) $raw) : null;
            if (!$fund || (int) $fund->bank_account_id !== (int) $account->id || (int) $fund->is_active !== 1) {
                return false;
            }
            return (int) $fund->id;
        };

        $parts = [];
        if (!empty($p['parts']) && is_array($p['parts'])) {
            $sum = 0.0;
            foreach ($p['parts'] as $part) {
                $v = $this->money($part['amount'] ?? 0);
                if ($v <= 0) {
                    continue;
                }
                $fid = $checkFund($part['fund_id'] ?? '');
                if ($fid === false) {
                    return $this->fail('Un control del reparto no pertenece a esa cuenta.');
                }
                $key = (string) ($fid ?? 0);
                $parts[$key] = [$fid, round(($parts[$key][1] ?? 0) + $v, 2)];
                $sum += $v;
            }
            if (!$parts) {
                return $this->fail('Indica cuánto sale de cada control.');
            }
            if (abs(round($sum, 2) - $amount) > 0.005) {
                return $this->fail('El reparto (' . number_format($sum, 2) . ') no coincide con el monto del pago (' . number_format($amount, 2) . ').');
            }
        } else {
            $fid = $checkFund($p['fund_id'] ?? '');
            if ($fid === false) {
                return $this->fail('El control elegido no pertenece a esa cuenta.');
            }
            $parts[] = [$fid, $amount];
        }

        $concept = mb_substr(trim((string) ($p['concept'] ?? '')), 0, 255);
        $db      = \Config\Database::connect();
        $db->transStart();

        $opId = $this->operations->insert([
            'operation_date' => $date,
            'kind'           => 'transferencia',
            'description'    => $concept !== '' ? $concept : 'Pago de tarjeta ' . $card->card_name,
            'total_amount'   => $amount,
            'user_id'        => session()->get('user_id'),
        ]);
        $step = 0;
        foreach ($parts as [$fid, $v]) {
            $this->movements->insert([
                'operation_id'    => $opId,
                'step'            => ++$step,
                'movement_date'   => $date,
                'from_account_id' => $account->id,
                'from_fund_id'    => $fid,
                'to_card_id'      => $card->id,
                'amount'          => $v,
                'category'        => 'Pago de tarjeta',
                'concept'         => $concept !== '' ? $concept : null,
                'is_fee'          => 0,
            ]);
        }

        $db->transComplete();
        if ($db->transStatus() === false) {
            return $this->fail('No se pudo guardar el pago.', 500);
        }

        registrar_bitacora(
            'Pago de tarjeta registrado',
            'Control de tarjetas',
            "Operación #{$opId}: pago de $" . number_format($amount, 2) . " a {$card->card_name} desde la cuenta #{$account->id}" . (count($parts) > 1 ? ' repartido entre ' . count($parts) . ' controles.' : '.'),
            session()->get('user_id')
        );

        return $this->response->setJSON(['status' => 'success', 'message' => 'Pago registrado.', 'id' => $opId]);
    }

    public function settings()
    {
        if (!tienePermiso('registrar_movimiento_bancario')) {
            return $this->fail('No tienes permiso para modificar tarjetas.', 403);
        }

        $p    = $this->request->getJSON(true) ?? $this->request->getPost();
        $card = $this->creditCard((int) ($p['card_id'] ?? 0));
        if (!$card) {
            return $this->fail('Tarjeta no encontrada.', 404);
        }

        $limit = trim((string) ($p['credit_limit'] ?? ''));
        $cut   = trim((string) ($p['cut_day'] ?? ''));
        $pay   = trim((string) ($p['pay_day'] ?? ''));
        $limitVal = $limit === '' ? null : $this->money($limit);
        if ($limitVal !== null && $limitVal < 0) {
            return $this->fail('El límite no puede ser negativo.');
        }
        foreach (['El día de corte' => $cut, 'El día de pago' => $pay] as $label => $v) {
            if ($v !== '' && (!ctype_digit($v) || (int) $v < 1 || (int) $v > 31)) {
                return $this->fail("{$label} debe ser un día del 1 al 31.");
            }
        }

        $this->cardsModel->update($card->id, [
            'credit_limit' => $limitVal,
            'cut_day'      => $cut === '' ? null : (int) $cut,
            'pay_day'      => $pay === '' ? null : (int) $pay,
        ]);

        registrar_bitacora(
            'Datos de tarjeta actualizados',
            'Control de tarjetas',
            "Tarjeta #{$card->id} {$card->card_name}: corte " . ($cut ?: '—') . ', pago ' . ($pay ?: '—') . ', límite ' . ($limitVal === null ? '—' : '$' . number_format($limitVal, 2)) . '.',
            session()->get('user_id')
        );

        return $this->response->setJSON(['status' => 'success', 'message' => 'Datos de la tarjeta guardados.']);
    }

    /** Elimina un plan de cuotas. Si nació de una compra registrada, también elimina ese gasto. */
    public function planDelete()
    {
        if (!tienePermiso('eliminar_movimiento_bancario')) {
            return $this->fail('No tienes permiso para eliminar movimientos bancarios.', 403);
        }

        $plan = $this->plans->find((int) $this->request->getPost('id'));
        if (!$plan) {
            return $this->fail('Plan de cuotas no encontrado.', 404);
        }

        $db = \Config\Database::connect();
        $db->transStart();
        if ($plan->operation_id) {
            $this->movements->where('operation_id', $plan->operation_id)->delete();
            $this->operations->delete($plan->operation_id);
        }
        $this->plans->delete($plan->id);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->fail('No se pudo eliminar el plan.', 500);
        }

        registrar_bitacora(
            'Plan de cuotas eliminado',
            'Control de tarjetas',
            "Plan #{$plan->id} ({$plan->description}) por $" . number_format((float) $plan->total_amount, 2) . ($plan->operation_id ? " y su gasto #{$plan->operation_id}" : '') . '.',
            session()->get('user_id')
        );

        return $this->response->setJSON(['status' => 'success', 'message' => 'Plan de cuotas eliminado.']);
    }

    // ------------------------------------------------------------------
    // Cálculo del panel
    // ------------------------------------------------------------------

    /** @return array{cards: array, totals: array} */
    private function panelData(string $today): array
    {
        $balances = [];
        foreach ($this->movements->cardBalances() as $c) {
            if ($c->card_type === 'credito') {
                $balances[(int) $c->id] = $c;
            }
        }
        if (!$balances) {
            return ['cards' => [], 'totals' => ['debt' => 0, 'due' => 0, 'upcoming' => 0, 'next_due' => null, 'cards' => 0]];
        }

        $extra = [];
        foreach ($this->cardsModel->whereIn('id', array_keys($balances))->findAll() as $c) {
            $extra[(int) $c->id] = $c;
        }

        $ids  = array_keys($balances);
        $legs = \Config\Database::connect()->table('bank_movements m')
            ->select('m.*, o.description AS op_description, o.kind AS op_kind')
            ->join('bank_operations o', 'o.id = m.operation_id', 'left')
            ->groupStart()->whereIn('m.from_card_id', $ids)->orWhereIn('m.to_card_id', $ids)->groupEnd()
            ->orderBy('m.movement_date', 'DESC')->orderBy('m.id', 'DESC')
            ->get()->getResult();

        $plansByCard = [];
        $planOps     = [];
        foreach ($this->plans->whereIn('card_id', $ids)->orderBy('purchase_date', 'DESC')->findAll() as $pl) {
            $plansByCard[(int) $pl->card_id][] = $pl;
            if ($pl->operation_id) {
                $planOps[(int) $pl->operation_id] = true;
            }
        }

        $zeroByCard = $this->plans->pendingByCard($today);

        $out    = [];
        $totals = ['debt' => 0.0, 'due' => 0.0, 'upcoming' => 0.0, 'next_due' => null, 'cards' => 0];

        foreach ($balances as $id => $bal) {
            $card = $extra[$id];
            $cut  = (int) ($card->cut_day ?? 0);
            $pay  = (int) ($card->pay_day ?? 0);

            $info = (object) [
                'id'          => $id,
                'name'        => $card->card_name,
                'bank'        => $card->bank_name,
                'class'       => $card->card_class,
                'last4'       => substr(preg_replace('/\D/', '', (string) $card->card_number), -4),
                'limit'       => $card->credit_limit !== null ? (float) $card->credit_limit : null,
                'cut_day'     => $cut ?: null,
                'pay_day'     => $pay ?: null,
                'balance'     => round((float) $bal->balance, 2),
                'debt'        => max(0.0, round(-(float) $bal->balance, 2)),
                'configured'  => $cut > 0 && $pay > 0,
                'last_cut'    => null, 'next_cut' => null, 'due_date' => null, 'days_to_due' => null,
                'billed'      => 0.0, 'paid' => 0.0, 'due_now' => 0.0, 'status' => 'sin_configurar',
                'cycle_spent' => 0.0, 'cycle_cuotas' => 0.0, 'upcoming' => 0.0,
                'plans'       => [], 'recent' => [], 'pending_installments' => 0.0,
            ];
            $info->available = $info->limit !== null ? round($info->limit - $info->debt, 2) : null;

            $charges  = [];
            $payments = 0.0;
            foreach ($legs as $l) {
                if ((int) $l->from_card_id === $id && $l->from_account_id === null && !isset($planOps[(int) $l->operation_id])) {
                    $charges[] = $l;
                }
                if ((int) $l->to_card_id === $id && $l->to_account_id === null) {
                    $payments += (float) $l->amount;
                }
                if (((int) $l->from_card_id === $id || (int) $l->to_card_id === $id)) {
                    $isPay = (int) $l->to_card_id === $id;
                    $info->recent[] = (object) [
                        'op'     => (int) $l->operation_id,
                        'date'   => $l->movement_date,
                        'type'   => $isPay ? 'pago' : ($l->is_fee ? 'comision' : (isset($planOps[(int) $l->operation_id]) ? 'cuotas' : 'compra')),
                        'text'   => $l->concept ?: ($l->op_description ?: ($l->category ?: '')),
                        'cat'    => $l->category,
                        'amount' => (float) $l->amount,
                    ];
                }
            }
            $info->paid = round($payments, 2);

            if ($info->configured) {
                $info->last_cut = CardCycle::lastCut($cut, $today);
                $info->next_cut = CardCycle::shift($cut, $info->last_cut, 1);
                $info->due_date = CardCycle::dueDate($cut, $pay, $info->last_cut);

                $billed = 0.0;
                foreach ($charges as $l) {
                    if ($l->movement_date <= $info->last_cut) {
                        $billed += (float) $l->amount;
                    } else {
                        $info->cycle_spent += (float) $l->amount;
                    }
                }

                foreach ($plansByCard[$id] ?? [] as $pl) {
                    $custom = $pl->custom_amounts ? json_decode($pl->custom_amounts, true) : null;
                    $sched = CardCycle::schedule($cut, $pl->purchase_date, (float) $pl->total_amount, (int) $pl->installments, (int) $pl->paid_before, is_array($custom) ? $custom : null);
                    $done  = (int) $pl->paid_before;
                    $remaining = 0.0;
                    $next = null;
                    foreach ($sched as $row) {
                        if ($row['cut'] <= $info->last_cut) {
                            $billed += $row['amount'];
                            $done++;
                        } else {
                            $remaining += $row['amount'];
                            if ($next === null) {
                                $next = $row;
                            }
                            if ($row['cut'] === $info->next_cut) {
                                $info->cycle_cuotas += $row['amount'];
                            }
                        }
                    }
                    $info->pending_installments += $remaining;
                    $info->plans[] = (object) [
                        'id'        => (int) $pl->id,
                        'text'      => $pl->description,
                        'total'     => (float) $pl->total_amount,
                        'n'         => (int) $pl->installments,
                        'done'      => $done,
                        'cuota'     => $sched ? $sched[0]['amount'] : round((float) $pl->total_amount / (int) $pl->installments, 2),
                        'remaining' => round($remaining, 2),
                        'next_cut'  => $next['cut'] ?? null,
                        'next_applied' => $next['applied'] ?? null,
                        'next_due'  => $next ? CardCycle::dueDate($cut, $pay, $next['cut']) : null,
                        'has_op'    => (bool) $pl->operation_id,
                        'date'      => $pl->purchase_date,
                        'finished'  => $done >= (int) $pl->installments,
                    ];
                }

                $info->billed      = round($billed, 2);
                $info->due_now     = max(0.0, round($billed - $payments, 2));
                $info->upcoming    = round($info->cycle_spent + $info->cycle_cuotas, 2);
                $info->days_to_due = (int) round((strtotime($info->due_date) - strtotime($today)) / 86400);
                if ($info->due_now <= 0.004) {
                    $info->status = 'al_dia';
                } elseif ($info->days_to_due < 0) {
                    $info->status = 'vencido';
                } elseif ($info->days_to_due <= 5) {
                    $info->status = 'por_vencer';
                } else {
                    $info->status = 'pendiente';
                }
            } else {
                foreach ($plansByCard[$id] ?? [] as $pl) {
                    $info->plans[] = (object) [
                        'id' => (int) $pl->id, 'text' => $pl->description, 'total' => (float) $pl->total_amount,
                        'n' => (int) $pl->installments, 'done' => (int) $pl->paid_before,
                        'cuota' => round((float) $pl->total_amount / (int) $pl->installments, 2),
                        'remaining' => 0.0, 'next_cut' => null, 'next_due' => null,
                        'has_op' => (bool) $pl->operation_id, 'date' => $pl->purchase_date, 'finished' => false,
                    ];
                }
            }

            $info->pending_installments = round($info->pending_installments, 2);
            // Deuda actual = revolvente + tasa cero (por cargar). El revolvente incluye lo ya cargado y por pagar.
            // Solo hace falta el día de corte (no el de pago) para saber qué cuotas faltan por cargar
            $info->zero_rate  = min((float) ($zeroByCard[$id] ?? 0), $info->debt);
            $info->revolving  = round($info->debt - $info->zero_rate, 2);
            $totals['debt'] += $info->debt;
            $totals['due']  += $info->due_now;
            $totals['upcoming'] += $info->upcoming;
            if ($info->due_now > 0 && $info->due_date && ($totals['next_due'] === null || $info->due_date < $totals['next_due'])) {
                $totals['next_due'] = $info->due_date;
            }
            $totals['cards']++;
            $out[] = $info;
        }

        foreach (['debt', 'due', 'upcoming'] as $k) {
            $totals[$k] = round($totals[$k], 2);
        }

        return ['cards' => $out, 'totals' => $totals];
    }

    /** Cuentas de ahorro con saldo y controles (para elegir de dónde sale el pago). */
    private function sources(): array
    {
        $funds = (new BankMovementModel())->fundBalances();
        $out   = [];
        foreach ($this->movements->accountBalances() as $a) {
            if ((int) $a->is_active !== 1) {
                continue;
            }
            $list = [];
            foreach ($funds[(int) $a->id] ?? [] as $f) {
                if ((int) $f->is_active === 1) {
                    $list[] = ['id' => (int) $f->id, 'name' => $f->name, 'balance' => round((float) $f->balance, 2)];
                }
            }
            $balance = round((float) $a->balance, 2);
            $out[] = [
                'id'         => (int) $a->id,
                'label'      => $a->bankname . ' ··' . substr(preg_replace('/\D/', '', (string) $a->account_number), -4) . ' (' . ($a->type ?: 'Cuenta') . ')',
                'balance'    => $balance,
                'unassigned' => round($balance - array_sum(array_column($list, 'balance')), 2),
                'funds'      => $list,
            ];
        }
        return $out;
    }

    private function categories(): array
    {
        $rows = \Config\Database::connect()->query(
            "SELECT category, COUNT(*) AS n FROM bank_movements WHERE category IS NOT NULL AND category <> ''
             AND category NOT IN ('Reparto','Comisión','Pago de tarjeta','Intereses','Salario') GROUP BY category ORDER BY n DESC, category LIMIT 30"
        )->getResultArray();
        $used = array_column($rows, 'category');
        foreach (['Alimentación', 'Transporte', 'Servicios', 'Salud', 'Entretenimiento', 'Compras', 'Hogar'] as $base) {
            if (!in_array($base, $used, true)) {
                $used[] = $base;
            }
        }
        return array_slice($used, 0, 14);
    }

    // ------------------------------------------------------------------
    // Utilidades
    // ------------------------------------------------------------------

    private function creditCard(int $id): ?object
    {
        $card = $id > 0 ? $this->cardsModel->find($id) : null;
        return ($card && $card->card_type === 'credito') ? $card : null;
    }

    private function date($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return date('Y-m-d');
        }
        $d = \DateTime::createFromFormat('Y-m-d', $value);
        return ($d && $d->format('Y-m-d') === $value) ? $value : null;
    }

    private function money($value): float
    {
        return round((float) str_replace(',', '', (string) $value), 2);
    }

    private function fail(string $message, int $code = 422)
    {
        return $this->response->setStatusCode($code)->setJSON(['status' => 'error', 'message' => $message]);
    }
}

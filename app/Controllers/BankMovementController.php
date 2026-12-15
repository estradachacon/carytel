<?php

namespace App\Controllers;

use App\Libraries\SavingsCalculator;
use App\Models\AccountFundModel;
use App\Models\BankAccountModel;
use App\Models\BankMovementModel;
use App\Models\BankOperationModel;
use App\Models\TarjetasCreditoModel;

/**
 * Registros bancarios: ingresos, gastos, transferencias, recorridos de varios pasos,
 * controles (fondos) dentro de cada cuenta, intereses diarios y metas de ahorro.
 */
class BankMovementController extends BaseController
{
    protected BankOperationModel $operationModel;
    protected BankMovementModel $movementModel;

    /** Cachés indexadas por id (para etiquetas y validación). */
    private ?array $accountsById = null;
    private ?array $cardsById    = null;
    private ?array $fundsById    = null;

    public const KINDS = ['ingreso', 'gasto', 'transferencia', 'multiple', 'reparto'];

    public function __construct()
    {
        $this->operationModel = new BankOperationModel();
        $this->movementModel  = new BankMovementModel();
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

        $filters = $this->readFilters();

        $data = array_merge(
            $this->summaryData($filters),
            $this->resultsData($filters),
            [
                'filters'    => $filters,
                'entities'   => $this->entityOptions(),
                'categories' => $this->categoryList(),
            ]
        );

        return view('bank_movements/index', $data);
    }

    /** Historial paginado (HTML parcial). */
    public function searchAjax()
    {
        if (!tienePermiso('ver_movimientos_bancarios')) {
            return $this->response->setStatusCode(403)->setBody('<div class="alert alert-danger">Sin permiso.</div>');
        }

        return view('bank_movements/_results', $this->resultsData($this->readFilters()));
    }

    /** Exporta a Excel todo el historial que cumple los filtros (sin paginar). */
    public function export()
    {
        $chk = requerirPermiso('ver_movimientos_bancarios');
        if ($chk !== true) {
            return $chk;
        }

        $f          = $this->readFilters();
        $operations = $this->applyFilters($f)->findAll();
        $this->hydrate($operations);
        $this->attachBalances($operations, $f);

        $sheet = ($ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet())->getActiveSheet();
        $sheet->setTitle('Movimientos');

        $headers = ['#', 'Fecha', 'Tipo', 'Origen', 'Destino', 'Categoría', 'Descripción', 'Pasos', 'Ingreso', 'Gasto', 'Transferido', 'Comisión', 'Saldo'];
        $sheet->fromArray($headers, null, 'A1');

        $r = 2;
        $sumIn = $sumOut = $sumTr = $sumFee = 0.0;
        foreach ($operations as $op) {
            $amount = (float) $op->total_amount;
            $in     = $op->kind === 'ingreso' ? $amount : null;
            $out    = $op->kind === 'gasto' ? $amount : null;
            $tr     = in_array($op->kind, ['ingreso', 'gasto'], true) ? null : $amount;
            $sumIn += (float) $in;
            $sumOut += (float) $out;
            $sumTr += (float) $tr;
            $sumFee += (float) $op->fees;

            $sheet->fromArray([
                (int) $op->id,
                \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel($op->operation_date),
                ucfirst((string) $op->kind),
                $op->origin,
                $op->dest,
                implode(', ', $op->cats),
                (string) ($op->description ?? ''),
                $op->steps,
                $in, $out, $tr,
                $op->fees > 0 ? (float) $op->fees : null,
                $op->balance,
            ], null, 'A' . $r);
            $r++;
        }

        $last = $r - 1;
        $sheet->setCellValue('G' . $r, 'TOTALES');
        foreach (['I' => $sumIn, 'J' => $sumOut, 'K' => $sumTr, 'L' => $sumFee] as $col => $v) {
            $sheet->setCellValue($col . $r, $v);
        }

        $sheet->getStyle('B2:B' . $last)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sheet->getStyle('I2:M' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('A1:M1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F4E78']],
            'alignment' => ['horizontal' => 'center'],
        ]);
        $sheet->getStyle('A' . $r . ':M' . $r)->getFont()->setBold(true);
        $sheet->getStyle('A1:M' . $r)->getBorders()->getAllBorders()->setBorderStyle('thin');
        $sheet->setAutoFilter('A1:M' . max($last, 1));
        $sheet->freezePane('A2');
        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $period   = ($f['date_from'] ?: 'inicio') . '_' . ($f['date_to'] ?: 'hoy');
        $filename = 'movimientos_bancarios_' . $period . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save('php://output');
        exit;
    }

    /** Saldos, controles, intereses y metas (HTML parcial). */
    public function summary()
    {
        if (!tienePermiso('ver_movimientos_bancarios')) {
            return $this->response->setStatusCode(403)->setBody('');
        }

        return view('bank_movements/_summary', $this->summaryData($this->readFilters()));
    }

    /** Opciones de origen/destino y controles para los modales (JSON). */
    public function entities()
    {
        if (!tienePermiso('ver_movimientos_bancarios')) {
            return $this->jsonError('Sin permiso.', 403);
        }

        return $this->response->setJSON([
            'status'     => 'success',
            'entities'   => $this->entityOptions(),
            'categories' => $this->categoryList(),
        ]);
    }

    /** Cálculo de interés día por día de una cuenta y un mes (HTML parcial). */
    public function interest()
    {
        if (!tienePermiso('ver_movimientos_bancarios')) {
            return $this->response->setStatusCode(403)->setBody('<div class="alert alert-danger">Sin permiso.</div>');
        }

        $accountId = (int) $this->request->getGet('account');
        $account   = $this->accounts()[$accountId] ?? null;
        if (!$account || !(int) $account->earns_interest || (float) $account->interest_rate <= 0) {
            return $this->response->setStatusCode(404)->setBody('<div class="alert alert-warning">La cuenta no tiene interés configurado.</div>');
        }

        $ym = (string) $this->request->getGet('month');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym)) {
            $ym = date('Y-m');
        }

        $calc = new SavingsCalculator();

        return view('bank_movements/_interest_detail', [
            'account' => $account,
            'label'   => $this->accountLabel($account),
            'calc'    => $calc->month($accountId, (float) $account->interest_rate, $ym),
        ]);
    }

    // ------------------------------------------------------------------
    // Guardar / eliminar movimientos
    // ------------------------------------------------------------------

    public function create()
    {
        return $this->persist(null);
    }

    /** Edita una operación existente: reemplaza sus datos y todos sus pasos. */
    public function update()
    {
        $payload = $this->request->getJSON(true) ?? $this->request->getPost();
        $id      = (int) ($payload['id'] ?? 0);
        if ($id <= 0 || !$this->operationModel->find($id)) {
            return $this->jsonError('Movimiento no encontrado.', 404);
        }

        return $this->persist($id);
    }

    /** Datos de una operación para precargar el formulario de edición. */
    public function show($id = 0)
    {
        if (!tienePermiso('ver_movimientos_bancarios')) {
            return $this->jsonError('Sin permiso.', 403);
        }
        $op = $this->operationModel->find((int) $id);
        if (!$op) {
            return $this->jsonError('Movimiento no encontrado.', 404);
        }

        $legs  = $this->movementModel->where('operation_id', $op->id)->orderBy('step', 'ASC')->orderBy('id', 'ASC')->findAll();
        $code  = function ($leg, string $side) {
            $card    = $leg->{$side . '_card_id'};
            $account = $leg->{$side . '_account_id'};
            if ($card) {
                return 'card:' . $card;
            }
            return $account ? 'account:' . $account : '';
        };
        $steps = [];
        foreach ($legs as $leg) {
            $n = (int) $leg->step;
            if ($leg->is_fee) {
                if (isset($steps[$n])) {
                    $steps[$n]['fee'] = (float) $leg->amount;
                }
                continue;
            }
            $from = $code($leg, 'from');
            $to   = $code($leg, 'to');
            $steps[$n] = [
                'from'      => $from !== '' ? $from : 'external',
                'from_fund' => $leg->from_fund_id ? (string) $leg->from_fund_id : '',
                'to'        => $to !== '' ? $to : 'expense',
                'to_fund'   => $leg->to_fund_id ? (string) $leg->to_fund_id : '',
                'amount'    => (float) $leg->amount,
                'fee'       => 0,
                'category'  => (string) ($leg->category ?? ''),
                'concept'   => (string) ($leg->concept ?? ''),
            ];
        }

        return $this->response->setJSON([
            'status'    => 'success',
            'operation' => [
                'id'             => (int) $op->id,
                'operation_date' => $op->operation_date,
                'description'    => (string) ($op->description ?? ''),
                'kind'           => $op->kind,
            ],
            'steps'     => array_values($steps),
        ]);
    }

    private function persist(?int $editId)
    {
        if (!tienePermiso('registrar_movimiento_bancario')) {
            return $this->jsonError('No tienes permiso para ' . ($editId ? 'modificar' : 'registrar') . ' movimientos bancarios.', 403);
        }

        $payload = $this->request->getJSON(true) ?? $this->request->getPost();
        $steps   = $payload['steps'] ?? [];

        if (!is_array($steps) || count($steps) === 0) {
            return $this->jsonError('Agrega al menos un paso al movimiento.');
        }
        if (count($steps) > 30) {
            return $this->jsonError('Máximo 30 pasos por operación.');
        }

        $date = trim((string) ($payload['operation_date'] ?? ''));
        if ($date === '') {
            $date = date('Y-m-d');
        }
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            return $this->jsonError('La fecha no es válida.');
        }

        $description = mb_substr(trim((string) ($payload['description'] ?? '')), 0, 255);

        // Validar y resolver cada paso
        $legs = [];
        foreach (array_values($steps) as $i => $step) {
            $n = $i + 1;

            $from = $this->resolveEntity((string) ($step['from'] ?? ''), 'from');
            if (is_string($from)) {
                return $this->jsonError("Paso {$n}: {$from}");
            }
            $to = $this->resolveEntity((string) ($step['to'] ?? ''), 'to');
            if (is_string($to)) {
                return $this->jsonError("Paso {$n}: {$to}");
            }

            $fromFund = $this->resolveFund($from, $step['from_fund'] ?? null);
            if (is_string($fromFund)) {
                return $this->jsonError("Paso {$n}: {$fromFund}");
            }
            $toFund = $this->resolveFund($to, $step['to_fund'] ?? null);
            if (is_string($toFund)) {
                return $this->jsonError("Paso {$n}: {$toFund}");
            }

            if ($from === null && $to === null) {
                return $this->jsonError("Paso {$n}: un ingreso externo no puede salir directo como gasto.");
            }
            if ($from !== null && $to !== null && $this->sameTarget($from, $fromFund, $to, $toFund)) {
                return $this->jsonError("Paso {$n}: el origen y el destino son la misma cuenta y el mismo control.");
            }

            $amount = round((float) str_replace(',', '', (string) ($step['amount'] ?? '0')), 2);
            if ($amount <= 0) {
                return $this->jsonError("Paso {$n}: el monto debe ser mayor a cero.");
            }

            $fee = round((float) str_replace(',', '', (string) ($step['fee'] ?? '0')), 2);
            if ($fee < 0) {
                return $this->jsonError("Paso {$n}: la comisión no puede ser negativa.");
            }
            if ($fee > 0 && $from === null) {
                return $this->jsonError("Paso {$n}: la comisión se cobra a una cuenta o tarjeta de origen.");
            }

            $category = mb_substr(trim((string) ($step['category'] ?? '')), 0, 80);
            $concept  = mb_substr(trim((string) ($step['concept'] ?? '')), 0, 255);

            $legs[] = [
                'step'            => $n,
                'movement_date'   => $date,
                'from_account_id' => $from['account_id'] ?? null,
                'from_card_id'    => $from['card_id'] ?? null,
                'from_fund_id'    => $fromFund,
                'to_account_id'   => $to['account_id'] ?? null,
                'to_card_id'      => $to['card_id'] ?? null,
                'to_fund_id'      => $toFund,
                'amount'          => $amount,
                'category'        => $category !== '' ? $category : null,
                'concept'         => $concept !== '' ? $concept : null,
                'is_fee'          => 0,
            ];

            if ($fee > 0) {
                $legs[] = [
                    'step'            => $n,
                    'movement_date'   => $date,
                    'from_account_id' => $from['account_id'] ?? null,
                    'from_card_id'    => $from['card_id'] ?? null,
                    'from_fund_id'    => $fromFund,
                    'to_account_id'   => null,
                    'to_card_id'      => null,
                    'to_fund_id'      => null,
                    'amount'          => $fee,
                    'category'        => 'Comisión',
                    'concept'         => 'Comisión del paso ' . $n,
                    'is_fee'          => 1,
                ];
            }
        }

        $mainLegs = array_values(array_filter($legs, fn ($l) => !$l['is_fee']));
        $kinds    = array_values(array_unique(array_map(fn ($l) => $this->legKind($l), $mainLegs)));
        // Varios pasos que salen del mismo origen son un reparto de un solo movimiento (no un recorrido)
        // Un gasto repartido entre controles de una misma cuenta sigue siendo un solo gasto:
        // para ellos se ignora el control de origen al comparar.
        $onlyExpenses = $kinds === ['gasto'];
        $sameFrom = count($mainLegs) > 1 && count(array_unique(array_map(
            fn ($l) => ($l['from_account_id'] ?? 0) . '|' . ($l['from_card_id'] ?? 0) . ($onlyExpenses ? '' : '|' . ($l['from_fund_id'] ?? 0)),
            $mainLegs
        ))) === 1;

        // Un pago/transferencia que sale de varios controles de una misma cuenta hacia un mismo destino
        $splitFromFunds = count($mainLegs) > 1 && count($kinds) === 1
            && count(array_unique(array_map(fn ($l) => ($l['from_account_id'] ?? 0) . '|' . ($l['from_card_id'] ?? 0), $mainLegs))) === 1
            && count(array_unique(array_map(fn ($l) => ($l['to_account_id'] ?? 0) . '|' . ($l['to_card_id'] ?? 0) . '|' . ($l['to_fund_id'] ?? 0), $mainLegs))) === 1;
        $sameFrom = $sameFrom || $splitFromFunds;

        if (count($mainLegs) === 1) {
            $kind = $kinds[0];
        } elseif ($kinds === ['reparto']) {
            $kind = 'reparto';
        } elseif ($sameFrom && count($kinds) === 1) {
            $kind = $kinds[0];
        } else {
            $kind = 'multiple';
        }

        if ($description === '') {
            $description = $kind === 'reparto' ? 'Reparto entre controles' : ($mainLegs[0]['concept'] ?? $mainLegs[0]['category'] ?? null);
        }

        $total = ($kind === 'reparto' || $sameFrom)
            ? array_sum(array_column($mainLegs, 'amount'))
            : $mainLegs[0]['amount'];

        $db = \Config\Database::connect();
        $db->transStart();

        $row = [
            'operation_date' => $date,
            'kind'           => $kind,
            'description'    => $description,
            'total_amount'   => $total,
        ];
        if ($editId) {
            $operationId = $editId;
            $this->operationModel->update($editId, $row);
            $this->movementModel->where('operation_id', $editId)->delete();
            // Si la operación es una compra a cuotas, el plan sigue su monto y fecha
            $planModel = new \App\Models\CardInstallmentModel();
            $plan      = $planModel->where('operation_id', $editId)->first();
            if ($plan && (int) $plan->paid_before === 0) {
                // Si el monto cambió, los montos de cuota a criterio ya no aplican: vuelven a cuotas iguales
                $custom = $plan->custom_amounts ? json_decode($plan->custom_amounts, true) : null;
                $keep   = is_array($custom) && abs(array_sum($custom) - $total) <= 0.005 ? $plan->custom_amounts : null;
                $planModel->update($plan->id, ['total_amount' => $total, 'purchase_date' => $date, 'custom_amounts' => $keep]);
            }
        } else {
            $operationId = $this->operationModel->insert($row + ['user_id' => session()->get('user_id')]);
        }

        foreach ($legs as $leg) {
            $leg['operation_id'] = $operationId;
            $this->movementModel->insert($leg);
        }

        $db->transComplete();

        if ($db->transStatus() === false || !$operationId) {
            return $this->jsonError('No se pudo guardar el movimiento.', 500);
        }

        $route = str_replace(' → | → ', ' | ', implode(' → ', $this->routeLabels($this->toObjects($mainLegs))));
        registrar_bitacora(
            $editId ? 'Movimiento bancario modificado' : 'Movimiento bancario registrado',
            'Registros bancarios',
            ($editId ? 'Se modificó la ' : '') . "Operación #{$operationId} ({$kind}) por $" . number_format($total, 2) . ": {$route}.",
            session()->get('user_id')
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => $editId ? 'Movimiento modificado. Los saldos se recalcularon.' : 'Movimiento registrado correctamente.',
            'id'      => $operationId,
        ]);
    }

    public function delete()
    {
        if (!tienePermiso('eliminar_movimiento_bancario')) {
            return $this->jsonError('No tienes permiso para eliminar movimientos bancarios.', 403);
        }

        $id = (int) $this->request->getPost('id');
        $op = $id > 0 ? $this->operationModel->find($id) : null;
        if (!$op) {
            return $this->jsonError('Movimiento no encontrado.', 404);
        }

        $db = \Config\Database::connect();
        $db->transStart();
        $this->movementModel->where('operation_id', $id)->delete();
        (new \App\Models\CardInstallmentModel())->where('operation_id', $id)->delete();
        $this->operationModel->delete($id);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('No se pudo eliminar el movimiento.', 500);
        }

        registrar_bitacora(
            'Movimiento bancario eliminado',
            'Registros bancarios',
            "Se eliminó la operación #{$id} ({$op->kind}) del {$op->operation_date} por $" . number_format((float) $op->total_amount, 2) . '.',
            session()->get('user_id')
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Movimiento eliminado. Los saldos se recalcularon.',
        ]);
    }

    // ------------------------------------------------------------------
    // Controles (fondos) de una cuenta
    // ------------------------------------------------------------------

    public function fundSave()
    {
        if (!tienePermiso('registrar_movimiento_bancario')) {
            return $this->jsonError('No tienes permiso para administrar controles.', 403);
        }

        $id        = (int) $this->request->getPost('id');
        $accountId = (int) $this->request->getPost('bank_account_id');
        $name      = mb_substr(trim((string) $this->request->getPost('name')), 0, 100);

        if ($name === '') {
            return $this->jsonError('Escribe el nombre del control.');
        }

        $model = new AccountFundModel();

        if ($id > 0) {
            $fund = $model->find($id);
            if (!$fund) {
                return $this->jsonError('Control no encontrado.', 404);
            }
            $accountId = (int) $fund->bank_account_id;
        } elseif (!isset($this->accounts()[$accountId])) {
            return $this->jsonError('Selecciona una cuenta válida.');
        }

        $dup = $model->where('bank_account_id', $accountId)->where('is_active', 1)
            ->where('LOWER(name)', mb_strtolower($name))
            ->where('id !=', $id)->first();
        if ($dup) {
            return $this->jsonError('Ya existe un control con ese nombre en esta cuenta.');
        }

        if ($id > 0) {
            $model->update($id, ['name' => $name]);
            $msg = 'Control actualizado.';
        } else {
            $id  = $model->insert(['bank_account_id' => $accountId, 'name' => $name, 'is_active' => 1]);
            $msg = 'Control creado.';
        }

        registrar_bitacora('Control de cuenta guardado', 'Registros bancarios',
            "Control #{$id} '{$name}' de la cuenta #{$accountId}.", session()->get('user_id'));

        return $this->response->setJSON(['status' => 'success', 'message' => $msg, 'id' => $id]);
    }

    public function fundDelete()
    {
        if (!tienePermiso('registrar_movimiento_bancario')) {
            return $this->jsonError('No tienes permiso para administrar controles.', 403);
        }

        $id    = (int) $this->request->getPost('id');
        $model = new AccountFundModel();
        $fund  = $id > 0 ? $model->find($id) : null;
        if (!$fund) {
            return $this->jsonError('Control no encontrado.', 404);
        }

        $balance = 0.0;
        foreach ($this->movementModel->fundBalances()[(int) $fund->bank_account_id] ?? [] as $f) {
            if ((int) $f->id === $id) {
                $balance = (float) $f->balance;
            }
        }
        if (abs($balance) >= 0.005) {
            return $this->jsonError('El control todavía tiene $' . number_format($balance, 2) . '. Reparte ese dinero a otro control o a "Sin asignar" antes de eliminarlo.');
        }

        $used = $this->movementModel->groupStart()->where('from_fund_id', $id)->orWhere('to_fund_id', $id)->groupEnd()->countAllResults();
        if ($used > 0) {
            $model->update($id, ['is_active' => 0]); // se conserva para el historial
        } else {
            $model->delete($id);
        }

        registrar_bitacora('Control de cuenta eliminado', 'Registros bancarios',
            "Control #{$id} '{$fund->name}' de la cuenta #{$fund->bank_account_id}.", session()->get('user_id'));

        return $this->response->setJSON(['status' => 'success', 'message' => 'Control eliminado.']);
    }

    // ------------------------------------------------------------------
    // Datos para las vistas
    // ------------------------------------------------------------------

    private function readFilters(): array
    {
        $get = fn ($k) => trim((string) ($this->request->getGet($k) ?? ''));

        $from = $get('date_from');
        $to   = $get('date_to');
        // Por defecto: mes actual (solo en la primera carga)
        if ($this->request->getGet('date_from') === null && $this->request->getGet('date_to') === null) {
            $from = date('Y-m-01');
            $to   = date('Y-m-t');
        }

        $isDate = fn ($v) => $v !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);

        return [
            'q'         => $get('q'),
            'date_from' => $isDate($from) ? $from : '',
            'date_to'   => $isDate($to) ? $to : '',
            'entity'    => preg_match('/^(account|card|fund):\d+$/', $get('entity')) ? $get('entity') : '',
            'balance'   => preg_match('/^(account|card|fund):\d+$/', $get('balance')) ? $get('balance') : '',
            'kind'      => in_array($get('kind'), self::KINDS, true) ? $get('kind') : '',
            'perPage'   => $this->request->getGet('perPage') === 'all' ? 100000 : max(1, min(500, (int) ($this->request->getGet('perPage') ?? 50))),
        ];
    }

    /** Aplica los filtros al modelo de operaciones (compartido por historial y exportación). */
    private function applyFilters(array $f): BankOperationModel
    {
        $db      = \Config\Database::connect();
        $builder = $this->operationModel;

        if ($f['date_from'] !== '') {
            $builder->where('operation_date >=', $f['date_from']);
        }
        if ($f['date_to'] !== '') {
            $builder->where('operation_date <=', $f['date_to']);
        }
        if ($f['kind'] !== '') {
            $builder->where('kind', $f['kind']);
        }
        if ($f['entity'] !== '') {
            [$type, $id] = explode(':', $f['entity']);
            $id   = (int) $id;
            $cols = ['account' => 'account_id', 'card' => 'card_id', 'fund' => 'fund_id'][$type];
            $sub  = "SELECT operation_id FROM bank_movements WHERE from_{$cols} = {$id} OR to_{$cols} = {$id}";
            $builder->where("bank_operations.id IN ({$sub})", null, false);
        }
        // "Saldo de": solo las operaciones que afectan a esa cuenta, tarjeta o control
        if ($f['balance'] !== '') {
            [$type, $id] = explode(':', $f['balance']);
            $id   = (int) $id;
            $cols = ['account' => 'account_id', 'card' => 'card_id', 'fund' => 'fund_id'][$type];
            $sub  = "SELECT operation_id FROM bank_movements WHERE from_{$cols} = {$id} OR to_{$cols} = {$id}";
            $builder->where("bank_operations.id IN ({$sub})", null, false);
        }
        if ($f['q'] !== '') {
            $sub = $db->table('bank_movements')->select('operation_id')
                ->groupStart()->like('category', $f['q'])->orLike('concept', $f['q'])->groupEnd()
                ->getCompiledSelect();
            $builder->groupStart()
                ->like('description', $f['q'])
                ->orWhere("bank_operations.id IN ({$sub})", null, false);
            if (ctype_digit($f['q'])) {
                $builder->orWhere('bank_operations.id', (int) $f['q']);
            }
            $builder->groupEnd();
        }

        return $builder->orderBy('operation_date', 'ASC')->orderBy('id', 'ASC');
    }

    /** Agrega tramos, recorrido, origen/destino y comisiones a las operaciones. */
    private function hydrate(array $operations): void
    {
        $legsByOp = [];
        if (!empty($operations)) {
            $ids  = array_map(fn ($o) => (int) $o->id, $operations);
            $legs = $this->movementModel->whereIn('operation_id', $ids)
                ->orderBy('operation_id')->orderBy('step')->orderBy('is_fee')
                ->findAll();
            foreach ($legs as $leg) {
                $leg->from_label = $this->sideLabel($leg, 'from');
                $leg->to_label   = $this->sideLabel($leg, 'to');
                $legsByOp[$leg->operation_id][] = $leg;
            }
        }

        foreach ($operations as $op) {
            $op->legs  = $legsByOp[$op->id] ?? [];
            $main      = array_values(array_filter($op->legs, fn ($l) => !$l->is_fee));
            $op->route = $this->routeLabels($main);
            $op->fees  = array_sum(array_map(fn ($l) => $l->is_fee ? (float) $l->amount : 0, $op->legs));

            $ends       = array_values(array_filter($op->route, fn ($r) => $r !== '|'));
            $op->origin = $ends ? reset($ends) : '';
            $op->dest   = $ends ? end($ends) : '';
            $op->steps  = count($main);
            $op->cats   = array_values(array_unique(array_filter(array_map(fn ($l) => $l->is_fee ? null : $l->category, $op->legs))));
        }
    }

    /** Expresión SQL del efecto de un tramo sobre lo filtrado (cuenta/tarjeta/control o todas las cuentas). */
    private function effectSql(array $f): string
    {
        $target = $f['balance'] !== '' ? $f['balance'] : $f['entity'];
        if ($target !== '') {
            [$type, $id] = explode(':', $target);
            $col = ['account' => 'account_id', 'card' => 'card_id', 'fund' => 'fund_id'][$type];
            $id  = (int) $id;
            return "(CASE WHEN m.to_{$col} = {$id} THEN m.amount ELSE 0 END - CASE WHEN m.from_{$col} = {$id} THEN m.amount ELSE 0 END)";
        }
        return '(CASE WHEN m.to_account_id IS NOT NULL THEN m.amount ELSE 0 END - CASE WHEN m.from_account_id IS NOT NULL THEN m.amount ELSE 0 END)';
    }

    /**
     * Saldo acumulado después de cada operación (orden fecha, id), sin importar búsqueda/tipo/fechas:
     * saldo real de las cuentas, o de la cuenta/tarjeta/control filtrado.
     */
    private function attachBalances(array $operations, array $f): void
    {
        if (empty($operations)) {
            return;
        }
        $db    = \Config\Database::connect();
        $expr  = $this->effectSql($f);
        $first = reset($operations);
        $last  = end($operations);

        $opening = (float) ($db->query(
            "SELECT COALESCE(SUM({$expr}), 0) AS s FROM bank_movements m
             JOIN bank_operations o ON o.id = m.operation_id
             WHERE o.operation_date < ? OR (o.operation_date = ? AND o.id < ?)",
            [$first->operation_date, $first->operation_date, $first->id]
        )->getRow()->s ?? 0);

        $rows = $db->query(
            "SELECT o.id, SUM({$expr}) AS net FROM bank_movements m
             JOIN bank_operations o ON o.id = m.operation_id
             WHERE (o.operation_date > ? OR (o.operation_date = ? AND o.id >= ?))
               AND (o.operation_date < ? OR (o.operation_date = ? AND o.id <= ?))
             GROUP BY o.id, o.operation_date ORDER BY o.operation_date, o.id",
            [$first->operation_date, $first->operation_date, $first->id, $last->operation_date, $last->operation_date, $last->id]
        )->getResult();

        $running = $opening;
        $after   = [];
        foreach ($rows as $r) {
            $running        += (float) $r->net;
            $after[$r->id]   = round($running, 2);
        }
        foreach ($operations as $op) {
            $op->balance = $after[$op->id] ?? null;
        }
    }

    private function resultsData(array $f): array
    {
        $builder    = $this->applyFilters($f);
        // Sin página (o "last"): la más reciente, que con orden ascendente es la última
        $pageParam = $this->request->getGet('page');
        if ($pageParam === null || $pageParam === '' || $pageParam === 'last') {
            $totalRows = $builder->countAllResults(false);
            $page      = max(1, (int) ceil($totalRows / $f['perPage']));
        } else {
            $page = max(1, (int) $pageParam);
        }
        $operations = $builder->paginate($f['perPage'], 'default', $page);
        $pager      = $builder->pager;
        $this->hydrate($operations);
        $this->attachBalances($operations, $f);

        return [
            'operations' => $operations,
            'pager'      => $pager,
            'filters'    => $f,
        ];
    }

    private function summaryData(array $f): array
    {
        $accounts = $this->movementModel->accountBalances();
        $cards    = $this->movementModel->cardBalances();
        $credit   = array_values(array_filter($cards, fn ($c) => $c->card_type === 'credito'));
        $funds    = $this->movementModel->fundBalances();
        $calc     = new SavingsCalculator();
        $today    = date('Y-m-d');

        foreach ($accounts as $a) {
            $a->balance    = round((float) $a->balance, 2);
            $a->funds      = $funds[(int) $a->id] ?? [];
            $a->unassigned = round($a->balance - array_sum(array_map(fn ($x) => (float) $x->balance, $a->funds)), 2);
            $a->interest   = null;
            $a->goal       = null;

            $rate = (float) $a->interest_rate;
            $pendingPrev = 0.0;
            $accruedNow  = 0.0;
            if ((int) $a->earns_interest === 1 && $rate > 0) {
                $current  = $calc->month((int) $a->id, $rate, date('Y-m'), $today);
                $previous = $calc->month((int) $a->id, $rate, date('Y-m', strtotime(date('Y-m-01') . ' -1 month')), $today);
                unset($current['days'], $previous['days']);
                $a->interest = ['current' => $current, 'previous' => $previous];
                $accruedNow  = $current['accrued'];
                if ($previous['registered'] === null) {
                    $pendingPrev = $previous['projected'];
                }
            }

            if ((float) $a->goal_amount > 0) {
                $start = $a->balance + $pendingPrev;
                $a->goal = [
                    'start'      => $start,
                    'pending'    => $pendingPrev,
                    'milestones' => $calc->projectGoal(
                        $start,
                        (int) $a->earns_interest === 1 ? $rate : 0.0,
                        (float) $a->contribution_amount,
                        (float) $a->goal_step,
                        (float) $a->goal_amount,
                        (int) $a->earns_interest === 1 ? $accruedNow : 0.0,
                        $today
                    ),
                ];
            }
        }

        $db = \Config\Database::connect();
        $period = $db->table('bank_movements');
        if ($f['date_from'] !== '') {
            $period->where('movement_date >=', $f['date_from']);
        }
        if ($f['date_to'] !== '') {
            $period->where('movement_date <=', $f['date_to']);
        }
        $row = $period->select(
            'SUM(CASE WHEN from_account_id IS NULL AND from_card_id IS NULL THEN amount ELSE 0 END) AS income,
             SUM(CASE WHEN to_account_id IS NULL AND to_card_id IS NULL THEN amount ELSE 0 END) AS expense',
            false
        )->get()->getRow();

        $debt = 0.0;
        $zeroByCard = (new \App\Models\CardInstallmentModel())->pendingByCard($today);
        foreach ($credit as $c) {
            $owed = $c->balance < 0 ? -(float) $c->balance : 0.0;
            // Deuda actual = revolvente + tasa cero (cuotas aún no cargadas)
            $c->zero_rate = min((float) ($zeroByCard[(int) $c->id] ?? 0), $owed);
            $c->revolving = round($owed - $c->zero_rate, 2);
            $debt += $owed;
        }

        return [
            'accounts'      => $accounts,
            'creditCards'   => $credit,
            'debitCards'    => array_values(array_filter($cards, fn ($c) => $c->card_type !== 'credito')),
            'totalAccounts' => array_sum(array_map(fn ($a) => (float) $a->balance, $accounts)),
            'creditDebt'    => $debt,
            'periodIncome'  => (float) ($row->income ?? 0),
            'periodExpense' => (float) ($row->expense ?? 0),
            'filters'       => $f,
        ];
    }

    /** Opciones agrupadas para los selects de origen y destino, con controles y saldos. */
    private function entityOptions(): array
    {
        $balances = [];
        foreach ($this->movementModel->accountBalances() as $b) {
            $balances[(int) $b->id] = round((float) $b->balance, 2);
        }
        $funds = $this->movementModel->fundBalances();

        $cardBal = [];
        foreach ($this->movementModel->cardBalances() as $cb) {
            $cardBal[(int) $cb->id] = round((float) $cb->balance, 2);
        }

        $accounts = [];
        foreach ($this->accounts() as $a) {
            $list = [];
            $sum  = 0.0;
            foreach ($funds[(int) $a->id] ?? [] as $fu) {
                $sum   += (float) $fu->balance;
                $list[] = [
                    'id'       => (int) $fu->id,
                    'name'     => $fu->name,
                    'balance'  => (float) $fu->balance,
                    'archived' => (int) $fu->is_active !== 1,
                ];
            }
            $bal = $balances[(int) $a->id] ?? 0.0;
            $accounts[] = [
                'value'      => 'account:' . $a->id,
                'id'         => (int) $a->id,
                'label'      => $this->accountLabel($a),
                'inactive'   => (int) $a->is_active !== 1,
                'balance'    => $bal,
                'unassigned' => round($bal - $sum, 2),
                'funds'      => $list,
            ];
        }

        $credit = [];
        $debit  = [];
        foreach ($this->cards() as $c) {
            if ($c->card_type === 'credito') {
                $credit[] = ['value' => 'card:' . $c->id, 'label' => $this->cardLabel($c), 'balance' => $cardBal[(int) $c->id] ?? 0.0];
                continue;
            }
            $linked  = $c->bank_account_id ? ($this->accounts()[$c->bank_account_id] ?? null) : null;
            $debit[] = [
                'value'    => 'card:' . $c->id,
                'label'    => $this->cardLabel($c) . ($linked ? ' → ' . $this->accountLabel($linked) : ''),
                'account'  => $linked ? 'account:' . $linked->id : null,
                'disabled' => $linked === null,
            ];
        }

        return [
            'accounts' => $accounts,
            'credit'   => $credit,
            'debit'    => $debit,
        ];
    }

    private function categoryList(): array
    {
        $rows = \Config\Database::connect()->table('bank_movements')
            ->select('category')->where('category IS NOT NULL', null, false)->where('is_fee', 0)
            ->groupBy('category')->orderBy('category')->get()->getResult();

        $base = ['Salario', 'Intereses', 'Ventas', 'Alimentación', 'Transporte', 'Servicios', 'Renta', 'Salud', 'Entretenimiento', 'Pago de tarjeta', 'Ahorro'];

        return array_values(array_unique(array_merge($base, array_map(fn ($r) => $r->category, $rows))));
    }

    // ------------------------------------------------------------------
    // Utilidades
    // ------------------------------------------------------------------

    /**
     * Convierte "account:ID", "card:ID", "external" o "expense" en ['account_id' => ?, 'card_id' => ?].
     * Devuelve null para externo/gasto y un string con el error si no es válido.
     */
    private function resolveEntity(string $code, string $side)
    {
        if ($code === 'external') {
            return $side === 'from' ? null : 'el destino no puede ser "Ingreso externo".';
        }
        if ($code === 'expense') {
            return $side === 'to' ? null : 'el origen no puede ser "Gasto".';
        }
        if (!preg_match('/^(account|card):(\d+)$/', $code, $m)) {
            return $side === 'from' ? 'selecciona el origen.' : 'selecciona el destino.';
        }

        $id = (int) $m[2];
        if ($m[1] === 'account') {
            if (!isset($this->accounts()[$id])) {
                return 'la cuenta seleccionada no existe.';
            }
            return ['account_id' => $id, 'card_id' => null];
        }

        $card = $this->cards()[$id] ?? null;
        if (!$card) {
            return 'la tarjeta seleccionada no existe.';
        }
        if ($card->card_type === 'credito') {
            return ['account_id' => null, 'card_id' => $id];
        }
        if (!$card->bank_account_id || !isset($this->accounts()[$card->bank_account_id])) {
            return "la tarjeta de débito \"{$card->card_name}\" no está asociada a una cuenta bancaria.";
        }

        return ['account_id' => (int) $card->bank_account_id, 'card_id' => $id];
    }

    /** Valida el control elegido para un lado del paso. null = "Sin asignar". */
    private function resolveFund(?array $side, $raw)
    {
        if ($raw === null || $raw === '' || $raw === '0' || $raw === 0) {
            return null;
        }
        if (!ctype_digit((string) $raw)) {
            return 'el control no es válido.';
        }
        if ($side === null || $side['account_id'] === null) {
            return 'los controles solo aplican a cuentas bancarias.';
        }

        $fund = $this->funds()[(int) $raw] ?? null;
        if (!$fund || (int) $fund->bank_account_id !== $side['account_id']) {
            return 'el control no pertenece a esa cuenta.';
        }
        if ((int) $fund->is_active !== 1) {
            return "el control \"{$fund->name}\" está archivado.";
        }

        return (int) $fund->id;
    }

    private function sameTarget(array $a, ?int $fundA, array $b, ?int $fundB): bool
    {
        if ($a['account_id'] !== null || $b['account_id'] !== null) {
            return $a['account_id'] === $b['account_id'] && $fundA === $fundB;
        }
        return $a['card_id'] === $b['card_id'];
    }

    private function legKind($leg): string
    {
        $leg     = (object) $leg;
        $hasFrom = $leg->from_account_id || $leg->from_card_id;
        $hasTo   = $leg->to_account_id || $leg->to_card_id;

        if (!$hasFrom) {
            return 'ingreso';
        }
        if (!$hasTo) {
            return 'gasto';
        }
        if ($leg->from_account_id && (int) $leg->from_account_id === (int) $leg->to_account_id) {
            return 'reparto';
        }
        return 'transferencia';
    }

    /** Recorrido legible: [origen, intermedio..., destino]; "|" marca un salto. */
    private function routeLabels(array $legs): array
    {
        // Pago o gasto repartido: varios controles de origen hacia un mismo destino -> "origen 1 + origen 2 → destino"
        if (count($legs) > 1) {
            $tos   = array_unique(array_map(fn ($l) => $this->sideLabel($l, 'to'), $legs));
            $froms = array_unique(array_map(fn ($l) => $this->sideLabel($l, 'from'), $legs));
            if (count($tos) === 1 && count($froms) === count($legs)) {
                return [implode(' + ', $froms), reset($tos)];
            }
        }

        // Reparto: mismo origen y varios destinos -> "origen → destino 1 + destino 2"
        if (count($legs) > 1) {
            $froms = array_unique(array_map(fn ($l) => $this->sideLabel($l, 'from'), $legs));
            if (count($froms) === 1) {
                $tos = array_unique(array_map(fn ($l) => $this->sideLabel($l, 'to'), $legs));
                return [reset($froms), implode(' + ', $tos)];
            }
        }

        $route = [];
        foreach ($legs as $leg) {
            $from = $this->sideLabel($leg, 'from');
            $to   = $this->sideLabel($leg, 'to');
            if (!empty($route) && end($route) !== $from) {
                $route[] = '|'; // el paso no parte del destino anterior
            }
            if (empty($route) || end($route) !== $from) {
                $route[] = $from;
            }
            $route[] = $to;
        }
        return $route;
    }

    private function sideLabel($leg, string $side): string
    {
        $leg       = (object) $leg;
        $cardId    = $leg->{$side . '_card_id'};
        $accountId = $leg->{$side . '_account_id'};
        $fundId    = $leg->{$side . '_fund_id'} ?? null;

        $fundSuffix = '';
        if ($accountId && ($fundId || $this->accountHasFunds((int) $accountId))) {
            $fund       = $fundId ? ($this->funds()[(int) $fundId] ?? null) : null;
            $fundSuffix = ' · ' . ($fund ? $fund->name : 'Sin asignar');
        }

        if ($cardId && isset($this->cards()[$cardId])) {
            return $this->cardLabel($this->cards()[$cardId]) . $fundSuffix;
        }
        if ($accountId && isset($this->accounts()[$accountId])) {
            return $this->accountLabel($this->accounts()[$accountId]) . $fundSuffix;
        }
        if ($cardId || $accountId) {
            return $cardId ? "Tarjeta #{$cardId} (eliminada)" : "Cuenta #{$accountId} (eliminada)";
        }

        return $side === 'from' ? 'Ingreso externo' : 'Gasto';
    }

    private function accountHasFunds(int $accountId): bool
    {
        foreach ($this->funds() as $f) {
            if ((int) $f->bank_account_id === $accountId) {
                return true;
            }
        }
        return false;
    }

    private function toObjects(array $rows): array
    {
        return array_map(fn ($r) => (object) $r, $rows);
    }

    private function accountLabel($a): string
    {
        return trim($a->bankname . ' ' . $this->last4($a->account_number)) . ' (' . ucfirst((string) $a->type) . ')';
    }

    private function cardLabel($c): string
    {
        $type = $c->card_type === 'credito' ? 'Crédito' : 'Débito';
        return trim(ucwords((string) $c->card_name) . ' ' . $this->last4($c->card_number)) . ' (' . $type . ')';
    }

    private function last4(?string $number): string
    {
        $digits = preg_replace('/\D/', '', (string) $number);
        return $digits !== '' ? '··' . substr($digits, -4) : '';
    }

    private function accounts(): array
    {
        if ($this->accountsById === null) {
            $this->accountsById = [];
            foreach ((new BankAccountModel())->where('deleted_at', null)->orderBy('bankname')->findAll() as $a) {
                $this->accountsById[(int) $a->id] = $a;
            }
        }
        return $this->accountsById;
    }

    private function cards(): array
    {
        if ($this->cardsById === null) {
            $this->cardsById = [];
            foreach ((new TarjetasCreditoModel())->where('deleted_at', null)->orderBy('card_type')->orderBy('bank_name')->findAll() as $c) {
                $this->cardsById[(int) $c->id] = $c;
            }
        }
        return $this->cardsById;
    }

    /** Todos los controles, incluidos los archivados (para etiquetas del historial). */
    private function funds(): array
    {
        if ($this->fundsById === null) {
            $this->fundsById = [];
            foreach ((new AccountFundModel())->orderBy('id')->findAll() as $f) {
                $this->fundsById[(int) $f->id] = $f;
            }
        }
        return $this->fundsById;
    }

    private function jsonError(string $message, int $code = 422)
    {
        return $this->response->setStatusCode($code)->setJSON([
            'status'  => 'error',
            'message' => $message,
        ]);
    }
}

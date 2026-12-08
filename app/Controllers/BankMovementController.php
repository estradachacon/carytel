<?php

namespace App\Controllers;

use App\Models\BankAccountModel;
use App\Models\BankMovementModel;
use App\Models\BankOperationModel;
use App\Models\TarjetasCreditoModel;

/**
 * Registros bancarios: ingresos, gastos, transferencias y recorridos de varios pasos
 * entre cuentas bancarias y tarjetas.
 */
class BankMovementController extends BaseController
{
    protected BankOperationModel $operationModel;
    protected BankMovementModel $movementModel;

    /** Caché de cuentas y tarjetas indexadas por id (para etiquetas y validación). */
    private ?array $accountsById = null;
    private ?array $cardsById    = null;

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

    /** Saldos e indicadores del periodo (HTML parcial). */
    public function summary()
    {
        if (!tienePermiso('ver_movimientos_bancarios')) {
            return $this->response->setStatusCode(403)->setBody('');
        }

        return view('bank_movements/_summary', $this->summaryData($this->readFilters()));
    }

    /** Opciones de origen/destino para el modal (JSON), por si cambian cuentas o tarjetas. */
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

    // ------------------------------------------------------------------
    // Guardar / eliminar
    // ------------------------------------------------------------------

    public function create()
    {
        if (!tienePermiso('registrar_movimiento_bancario')) {
            return $this->jsonError('No tienes permiso para registrar movimientos bancarios.', 403);
        }

        $payload = $this->request->getJSON(true) ?? $this->request->getPost();
        $steps   = $payload['steps'] ?? [];

        if (!is_array($steps) || count($steps) === 0) {
            return $this->jsonError('Agrega al menos un paso al movimiento.');
        }
        if (count($steps) > 20) {
            return $this->jsonError('Máximo 20 pasos por operación.');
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

            if ($from === null && $to === null) {
                return $this->jsonError("Paso {$n}: un ingreso externo no puede salir directo como gasto.");
            }
            if ($from !== null && $to !== null && $this->sameTarget($from, $to)) {
                return $this->jsonError("Paso {$n}: el origen y el destino afectan la misma cuenta o tarjeta.");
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
                'to_account_id'   => $to['account_id'] ?? null,
                'to_card_id'      => $to['card_id'] ?? null,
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
                    'to_account_id'   => null,
                    'to_card_id'      => null,
                    'amount'          => $fee,
                    'category'        => 'Comisión',
                    'concept'         => 'Comisión del paso ' . $n,
                    'is_fee'          => 1,
                ];
            }
        }

        $mainLegs = array_values(array_filter($legs, fn ($l) => !$l['is_fee']));
        if (count($mainLegs) === 1) {
            $l    = $mainLegs[0];
            $kind = $this->legKind($l);
        } else {
            $kind = 'multiple';
        }

        if ($description === '') {
            $description = $mainLegs[0]['concept'] ?? $mainLegs[0]['category'] ?? null;
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $operationId = $this->operationModel->insert([
            'operation_date' => $date,
            'kind'           => $kind,
            'description'    => $description,
            'total_amount'   => $mainLegs[0]['amount'],
            'user_id'        => session()->get('user_id'),
        ]);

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
            'Movimiento bancario registrado',
            'Registros bancarios',
            "Operación #{$operationId} ({$kind}) por $" . number_format($mainLegs[0]['amount'], 2) . ": {$route}.",
            session()->get('user_id')
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Movimiento registrado correctamente.',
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
            'entity'    => preg_match('/^(account|card):\d+$/', $get('entity')) ? $get('entity') : '',
            'kind'      => in_array($get('kind'), ['ingreso', 'gasto', 'transferencia', 'multiple'], true) ? $get('kind') : '',
            'perPage'   => max(1, min(100, (int) ($this->request->getGet('perPage') ?? 10))),
        ];
    }

    private function resultsData(array $f): array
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
            $id  = (int) $id;
            $sub = $type === 'account'
                ? "SELECT operation_id FROM bank_movements WHERE from_account_id = {$id} OR to_account_id = {$id}"
                : "SELECT operation_id FROM bank_movements WHERE from_card_id = {$id} OR to_card_id = {$id}";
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

        $builder->orderBy('operation_date', 'DESC')->orderBy('id', 'DESC');

        $operations = $builder->paginate($f['perPage']);
        $pager      = $builder->pager;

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
        }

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
        foreach ($credit as $c) {
            if ($c->balance < 0) {
                $debt += -$c->balance;
            }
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

    /** Opciones agrupadas para los selects de origen y destino del modal. */
    private function entityOptions(): array
    {
        $accounts = [];
        foreach ($this->accounts() as $a) {
            $accounts[] = [
                'value'    => 'account:' . $a->id,
                'label'    => $this->accountLabel($a),
                'inactive' => (int) $a->is_active !== 1,
            ];
        }

        $credit = [];
        $debit  = [];
        foreach ($this->cards() as $c) {
            if ($c->card_type === 'credito') {
                $credit[] = ['value' => 'card:' . $c->id, 'label' => $this->cardLabel($c)];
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

        $base = ['Salario', 'Ventas', 'Alimentación', 'Transporte', 'Servicios', 'Renta', 'Salud', 'Entretenimiento', 'Pago de tarjeta', 'Ahorro'];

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

    private function sameTarget(array $a, array $b): bool
    {
        if ($a['account_id'] !== null || $b['account_id'] !== null) {
            return $a['account_id'] === $b['account_id'];
        }
        return $a['card_id'] === $b['card_id'];
    }

    private function legKind($leg): string
    {
        $leg    = (object) $leg;
        $hasFrom = $leg->from_account_id || $leg->from_card_id;
        $hasTo   = $leg->to_account_id || $leg->to_card_id;

        if (!$hasFrom) {
            return 'ingreso';
        }
        if (!$hasTo) {
            return 'gasto';
        }
        return 'transferencia';
    }

    /** Recorrido legible: [origen, intermedio..., destino]. */
    private function routeLabels(array $legs): array
    {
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

        if ($cardId && isset($this->cards()[$cardId])) {
            return $this->cardLabel($this->cards()[$cardId]);
        }
        if ($accountId && isset($this->accounts()[$accountId])) {
            return $this->accountLabel($this->accounts()[$accountId]);
        }
        if ($cardId || $accountId) {
            return $cardId ? "Tarjeta #{$cardId} (eliminada)" : "Cuenta #{$accountId} (eliminada)";
        }

        return $side === 'from' ? 'Ingreso externo' : 'Gasto';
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

    private function jsonError(string $message, int $code = 422)
    {
        return $this->response->setStatusCode($code)->setJSON([
            'status'  => 'error',
            'message' => $message,
        ]);
    }
}

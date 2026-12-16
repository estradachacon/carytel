<?php

namespace App\Controllers;

use App\Models\ReceiptItemModel;
use App\Models\ReceiptModel;

/**
 * Recibos de dinero entregados a los clientes. Se guardan con numeración anual
 * (el número reinicia cada año) para consultar a largo plazo quién pagó.
 */
class ReceiptController extends BaseController
{
    protected ReceiptModel $receipts;
    protected ReceiptItemModel $items;

    public function __construct()
    {
        $this->receipts = new ReceiptModel();
        $this->items    = new ReceiptItemModel();
    }

    // ------------------------------------------------------------------
    // Vistas
    // ------------------------------------------------------------------

    public function index()
    {
        $chk = requerirPermiso('ver_recibos');
        if ($chk !== true) {
            return $chk;
        }

        $db   = \Config\Database::connect();
        $year = trim((string) ($this->request->getGet('year') ?? date('Y')));
        $year = $year === 'all' ? 'all' : (string) (int) $year;
        $q    = trim((string) $this->request->getGet('q'));

        $apply = function ($builder) use ($year, $q, $db) {
            if ($year !== 'all') {
                $builder->where('receipts.year', (int) $year);
            }
            if ($q !== '') {
                $sub = $db->table('receipt_items')->select('receipt_id')->like('concept', $q)->getCompiledSelect();
                $builder->groupStart()
                    ->like('receipts.client_name', $q)
                    ->orWhere("receipts.id IN ({$sub})", null, false);
                if (ctype_digit($q)) {
                    $builder->orWhere('receipts.number', (int) $q);
                }
                $builder->groupEnd();
            }
            return $builder;
        };

        // Lista paginada
        $list = $apply($this->receipts)->orderBy('receipts.receipt_date', 'DESC')->orderBy('receipts.id', 'DESC');
        $rows = $list->paginate(15);
        $pager = $list->pager;

        // Totales (los anulados no cuentan)
        $kpi = $apply($db->table('receipts'))
            ->select('COUNT(*) AS n, COUNT(DISTINCT client_name) AS clients, COALESCE(SUM(total), 0) AS total', false)
            ->where('voided_at', null)->get()->getRow();

        // Quién pagó: total por cliente
        $byClient = $apply($db->table('receipts'))
            ->select('client_name, COUNT(*) AS n, SUM(total) AS total, MAX(receipt_date) AS last_date', false)
            ->where('voided_at', null)
            ->groupBy('client_name')->orderBy('total', 'DESC')->limit(100)->get()->getResult();

        $years = array_map(fn ($r) => (int) $r->year, $db->table('receipts')->select('year')->distinct()->orderBy('year', 'DESC')->get()->getResult());
        if (!in_array((int) date('Y'), $years, true)) {
            array_unshift($years, (int) date('Y'));
        }

        return view('receipts/index', [
            'receipts' => $rows,
            'pager'    => $pager,
            'kpi'      => $kpi,
            'byClient' => $byClient,
            'years'    => $years,
            'year'     => $year,
            'q'        => $q,
        ]);
    }

    public function new()
    {
        $chk = requerirPermiso('crear_recibo');
        if ($chk !== true) {
            return $chk;
        }

        $clients = array_map(
            fn ($r) => $r->client_name,
            \Config\Database::connect()->table('receipts')->select('client_name, MAX(id) AS last_id', false)
                ->groupBy('client_name')->orderBy('last_id', 'DESC')->limit(300)->get()->getResult()
        );

        return view('receipts/new', ['clients' => $clients]);
    }

    public function show($id = 0)
    {
        $chk = requerirPermiso('ver_recibos');
        if ($chk !== true) {
            return $chk;
        }

        $receipt = $this->receipts->find((int) $id);
        if (!$receipt) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Recibo no encontrado');
        }

        return view('receipts/show', [
            'receipt' => $receipt,
            'items'   => $this->items->where('receipt_id', $receipt->id)->orderBy('line_no')->findAll(),
            'issuer'  => (string) (setting('receipt_issuer') ?: ReceiptModel::ISSUER),
        ]);
    }

    // ------------------------------------------------------------------
    // Acciones
    // ------------------------------------------------------------------

    public function create()
    {
        if (!tienePermiso('crear_recibo')) {
            return $this->fail('No tienes permiso para crear recibos.', 403);
        }

        $p = $this->request->getJSON(true) ?? $this->request->getPost();

        $date = trim((string) ($p['receipt_date'] ?? ''));
        $d    = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            return $this->fail('La fecha no es válida.');
        }

        $client = mb_substr(trim((string) ($p['client_name'] ?? '')), 0, 150);
        if ($client === '') {
            return $this->fail('Escribe el nombre del cliente.');
        }

        $lines = [];
        $total = 0.0;
        foreach (array_values($p['items'] ?? []) as $i => $it) {
            $n       = $i + 1;
            $concept = mb_substr(trim((string) ($it['concept'] ?? '')), 0, 255);
            $qty     = round((float) str_replace(',', '', (string) ($it['quantity'] ?? '0')), 2);
            $price   = round((float) str_replace(',', '', (string) ($it['unit_price'] ?? '0')), 2);

            if ($concept === '' && $qty <= 0 && $price <= 0) {
                continue;   // línea vacía
            }
            if ($concept === '') {
                return $this->fail("Línea {$n}: escribe el concepto.");
            }
            if ($qty <= 0) {
                return $this->fail("Línea {$n}: la cantidad debe ser mayor a cero.");
            }
            if ($price < 0) {
                return $this->fail("Línea {$n}: el valor no puede ser negativo.");
            }
            $sub     = round($qty * $price, 2);
            $total  += $sub;
            $lines[] = ['quantity' => $qty, 'concept' => $concept, 'unit_price' => $price, 'subtotal' => $sub];
        }
        if (!$lines) {
            return $this->fail('Agrega al menos una línea al recibo.');
        }
        $total = round($total, 2);
        if ($total <= 0) {
            return $this->fail('El total del recibo debe ser mayor a cero.');
        }

        $year = (int) $d->format('Y');
        $db   = \Config\Database::connect();
        $id   = null;
        $number = 0;

        // El número es el siguiente del año; el índice único (year, number) evita duplicados si dos se guardan a la vez
        for ($try = 0; $try < 3 && !$id; $try++) {
            $db->transStart();
            $number = (int) $db->query('SELECT COALESCE(MAX(number), 0) + 1 AS n FROM receipts WHERE year = ? FOR UPDATE', [$year])->getRow()->n;
            try {
                $this->receipts->insert([
                    'year'         => $year,
                    'number'       => $number,
                    'receipt_date' => $date,
                    'client_name'  => $client,
                    'total'        => $total,
                    'user_id'      => session()->get('user_id'),
                ]);
                $id = $this->receipts->getInsertID();
                foreach ($lines as $k => $line) {
                    $this->items->insert($line + ['receipt_id' => $id, 'line_no' => $k + 1]);
                }
            } catch (\Throwable $e) {
                $id = null;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                $id = null;
            }
        }

        if (!$id) {
            return $this->fail('No se pudo guardar el recibo. Intenta de nuevo.', 500);
        }

        registrar_bitacora(
            'Recibo creado',
            'Recibos',
            'Recibo ' . ReceiptModel::code((object) ['number' => $number, 'year' => $year]) . ' a nombre de ' . $client . ' por $' . number_format($total, 2) . '.',
            $id
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Recibo ' . ReceiptModel::code((object) ['number' => $number, 'year' => $year]) . ' guardado.',
            'id'      => (int) $id,
            'url'     => base_url('receipts/' . $id),
        ]);
    }

    /** Anula un recibo: queda en el historial (su número no se reutiliza) pero no suma en los totales. */
    public function void()
    {
        if (!tienePermiso('anular_recibo')) {
            return $this->fail('No tienes permiso para anular recibos.', 403);
        }

        $p       = $this->request->getJSON(true) ?? $this->request->getPost();
        $receipt = $this->receipts->find((int) ($p['id'] ?? 0));
        if (!$receipt) {
            return $this->fail('Recibo no encontrado.', 404);
        }
        if ($receipt->voided_at) {
            return $this->fail('Ese recibo ya estaba anulado.');
        }

        $reason = mb_substr(trim((string) ($p['reason'] ?? '')), 0, 255);
        $this->receipts->update($receipt->id, ['voided_at' => date('Y-m-d H:i:s'), 'void_reason' => $reason !== '' ? $reason : null]);

        registrar_bitacora(
            'Recibo anulado',
            'Recibos',
            'Recibo ' . ReceiptModel::code($receipt) . ' de ' . $receipt->client_name . ' por $' . number_format((float) $receipt->total, 2) . ' anulado' . ($reason !== '' ? ": {$reason}" : '') . '.',
            $receipt->id
        );

        return $this->response->setJSON(['status' => 'success', 'message' => 'Recibo anulado.']);
    }

    private function fail(string $message, int $code = 422)
    {
        return $this->response->setStatusCode($code)->setJSON(['status' => 'error', 'message' => $message]);
    }
}

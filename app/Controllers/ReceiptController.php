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

        return view('receipts/new', ['clients' => $clients, 'suggested' => $this->nextNumber((int) date('Y'))]);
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
        return $this->persist(null);
    }

    public function edit($id = 0)
    {
        $chk = requerirPermiso('editar_recibo');
        if ($chk !== true) {
            return $chk;
        }
        $receipt = $this->receipts->find((int) $id);
        if (!$receipt) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Recibo no encontrado');
        }
        $db = \Config\Database::connect();
        $clients = array_map(
            fn ($r) => $r->client_name,
            $db->table('receipts')->select('client_name, MAX(id) AS last_id', false)->groupBy('client_name')->orderBy('last_id', 'DESC')->limit(300)->get()->getResult()
        );

        return view('receipts/new', [
            'clients'   => $clients,
            'receipt'   => $receipt,
            'items'     => $this->items->where('receipt_id', $receipt->id)->orderBy('line_no')->findAll(),
            'suggested' => $this->nextNumber((int) $receipt->year),
        ]);
    }

    public function update()
    {
        if (!tienePermiso('editar_recibo')) {
            return $this->fail('No tienes permiso para editar recibos.', 403);
        }
        $p  = $this->request->getJSON(true) ?? $this->request->getPost();
        $id = (int) ($p['id'] ?? 0);
        if (!$this->receipts->find($id)) {
            return $this->fail('Recibo no encontrado.', 404);
        }
        return $this->persist($id);
    }

    /** Siguiente número sugerido para un año: el mayor existente + 1. */
    public function nextNumberJson()
    {
        $year = (int) ($this->request->getGet('year') ?: date('Y'));
        return $this->response->setJSON(['number' => $this->nextNumber($year)]);
    }

    private function nextNumber(int $year): int
    {
        return (int) \Config\Database::connect()->query('SELECT COALESCE(MAX(number), 0) + 1 AS n FROM receipts WHERE year = ?', [$year])->getRow()->n;
    }

    /** Crea ($id null) o actualiza un recibo con los datos del JSON recibido. */
    private function persist(?int $id)
    {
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

        $year   = (int) $d->format('Y');
        $manual = (int) ($p['number'] ?? 0);
        if ($manual < 0 || $manual > 9999999) {
            return $this->fail('El número de recibo no es válido.');
        }
        $db     = \Config\Database::connect();
        $number = $manual;
        $saved  = null;
        $tries  = $manual > 0 ? 1 : 3;   // con número automático se reintenta si otro guardó a la vez

        for ($try = 0; $try < $tries && !$saved; $try++) {
            $db->transStart();
            if ($manual === 0) {
                $number = (int) $db->query('SELECT COALESCE(MAX(number), 0) + 1 AS n FROM receipts WHERE year = ? FOR UPDATE', [$year])->getRow()->n;
            }
            $dup = $db->table('receipts')->where('year', $year)->where('number', $number);
            if ($id) {
                $dup->where('id !=', $id);
            }
            if ($dup->countAllResults() > 0) {
                $db->transComplete();
                return $this->fail('Ya existe el recibo ' . ReceiptModel::code((object) ['number' => $number, 'year' => $year]) . '. Usa otro número (sugerido: ' . $this->nextNumber($year) . ').');
            }
            try {
                $row = ['year' => $year, 'number' => $number, 'receipt_date' => $date, 'client_name' => $client, 'total' => $total];
                if ($id) {
                    $this->receipts->update($id, $row);
                    $this->items->where('receipt_id', $id)->delete();
                    $saved = $id;
                } else {
                    $this->receipts->insert($row + ['user_id' => session()->get('user_id')]);
                    $saved = $this->receipts->getInsertID();
                }
                foreach ($lines as $k => $line) {
                    $this->items->insert($line + ['receipt_id' => $saved, 'line_no' => $k + 1]);
                }
            } catch (\Throwable $e) {
                $saved = null;
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                $saved = null;
            }
        }

        if (!$saved) {
            return $this->fail('No se pudo guardar el recibo. Intenta de nuevo.', 500);
        }

        $code = ReceiptModel::code((object) ['number' => $number, 'year' => $year]);
        registrar_bitacora(
            $id ? 'Recibo editado' : 'Recibo creado',
            'Recibos',
            'Recibo ' . $code . ' a nombre de ' . $client . ' por $' . number_format($total, 2) . '.',
            $saved
        );

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Recibo ' . $code . ($id ? ' actualizado.' : ' guardado.'),
            'id'      => (int) $saved,
            'url'     => base_url('receipts/' . $saved),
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

<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\TarjetasCreditoModel;
use App\Models\BankAccountModel;

class TarjetasCreditoController extends BaseController
{
    protected $tarjetasCreditoModel;

    public function __construct()
    {
        $this->tarjetasCreditoModel = new TarjetasCreditoModel();
    }
    public function index()
    {
        $chk = requerirPermiso('ver_tarjetas');
        if ($chk !== true) {
            return $chk;
        }

        $q       = trim($this->request->getGet('q') ?? '');
        $alpha   = trim($this->request->getGet('alpha') ?? '');
        $perPage = max(1, intval($this->request->getGet('perPage') ?? 10));

        $builder = $this->tarjetasCreditoModel
            ->select('cards.id, bank_name, card_name, propietary, card_type, card_number, card_valid, card_sec, cards.created_at, cards.updated_at, card_class, cards.deleted_at, cards.bank_account_id, ba.bankname AS account_bank, ba.account_number AS account_number')
            ->join('bank_accounts ba', 'ba.id = cards.bank_account_id', 'left');

        if ($q !== '') {
            $builder = $builder
                ->groupStart()
                ->like('bank_name', $q)
                ->orLike('card_number', $q)
                ->orLike('cards.id', $q)
                ->orLike('propietary', $q)
                ->orLike('card_type', $q)
                ->orLike('card_class', $q)
                ->groupEnd();
        }

        if ($alpha !== '') {
            $builder = $builder->like('bank_name', $alpha, 'after');
        }

        $data = [
            'q'        => $q,
            'alpha'    => $alpha,
            'perPage'  => $perPage,
            'cards'    => $builder->paginate($perPage),
            'pager'    => $builder->pager,
            'bankAccounts' => $this->bankAccountsList(),
        ];

        return view('cards/index', $data);
    }

    public function create()
    {
        $chk = requerirPermiso('crear_tarjeta');
        if ($chk !== true) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status'  => 'error',
                    'message' => 'No tienes permiso para crear tarjetas de crédito.',
                ]);
            }
            return $chk;
        }

        $data = [
            'bank_name' => $this->request->getPost('bank_name'),
            'card_name' => $this->request->getPost('card_name'),
            'propietary' => $this->request->getPost('propietary'),
            'card_type' => $this->request->getPost('card_type'),
            'card_number' => $this->request->getPost('card_number'),
            'card_valid' => $this->request->getPost('card_valid'),
            'card_sec' => $this->request->getPost('card_sec'),
            'card_class' => $this->request->getPost('card_class'),
            'bank_account_id' => $this->linkedAccountId($this->request->getPost('card_type'), $this->request->getPost('bank_account_id')),
        ];

        if ($this->tarjetasCreditoModel->insert($data)) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => 'Tarjeta de crédito creada exitosamente.',
            ]);
        }

        return $this->response->setStatusCode(422)->setJSON([
            'status'  => 'error',
            'message' => 'No se pudo guardar la tarjeta de crédito.',
            'errors'  => $this->tarjetasCreditoModel->errors(),
        ]);
    }
    public function searchAjax()
    {
        $q = trim($this->request->getGet('q') ?? '');
        $perPage = (int)($this->request->getGet('perPage') ?? 10);

        $builder = $this->tarjetasCreditoModel
            ->select('cards.id, bank_name, card_name, propietary, card_type, card_number, card_valid, card_sec, card_class, cards.created_at, cards.updated_at, cards.deleted_at, cards.bank_account_id, ba.bankname AS account_bank, ba.account_number AS account_number')
            ->join('bank_accounts ba', 'ba.id = cards.bank_account_id', 'left');

        if ($q !== '') {
            $builder->groupStart()
                ->like('bank_name', $q)
                ->orLike('cards.id', $q)
                ->groupEnd();
        }

        $builder->orderBy('cards.id', 'ASC');

        $accounts = $builder->paginate($perPage);

        $data = [
            'q'        => $q,
            'cards' => $accounts,
            'pager'    => $builder->pager,
        ];

        return view('cards/_account_results', $data);
    }

    public function delete($id = null)
    {
        $chk = requerirPermiso('eliminar_tarjeta');
        if ($chk !== true) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'No tienes permiso para eliminar tarjetas de crédito.',
            ]);
        }

        $cardId = $this->request->getPost('id') ?? $id;

        if (empty($cardId) || !is_numeric($cardId)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'No se recibió un ID de tarjeta válido.',
            ]);
        }

        if ($this->tarjetasCreditoModel->delete((int) $cardId)) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => 'Tarjeta de crédito eliminada exitosamente.',
            ]);
        }

        return $this->response->setStatusCode(422)->setJSON([
            'status'  => 'error',
            'message' => 'No se pudo eliminar la tarjeta de crédito.',
            'errors'  => $this->tarjetasCreditoModel->errors(),
        ]);
    }

    public function edit($id)
    {
        $account = $this->tarjetasCreditoModel->find($id);

        if (!$account) {
            return redirect()->to('/cards')->with('error', 'Tarjeta de crédito no encontrada.');
        }

        $data = [
            'accounts'     => $account,
            'bankAccounts' => $this->bankAccountsList(),
        ];

        return view('cards/edit', $data);
    }
    public function update($id)
    {
        helper(['form']);
        $session = session();
        $tarjetasCreditoModel = $this->tarjetasCreditoModel;

        $oldAccount = $tarjetasCreditoModel->find($id);

        if (!$oldAccount) {
            return redirect()->to('/cards')->with('error', 'Tarjeta de crédito no encontrada.');
        }

        $post = $this->request->getPost();

        // Candidatos enviados desde el formulario
        // Revisa si tu input se llama bank_name o bankname, y card_number o account_number
        $candidates = [
            'bank_name'   => $post['bank_name'] ?? $post['bankname'] ?? null,
            'card_name'   => $post['card_name'] ?? null,
            'propietary'  => $post['propietary'] ?? null,
            'card_type'   => $post['card_type'] ?? null,
            'card_number' => $post['card_number'] ?? $post['account_number'] ?? null,
            'card_valid'  => $post['card_valid'] ?? null,
            'card_sec'    => $post['card_sec'] ?? null,
            'card_class'  => $post['card_class'] ?? null,
        ];

        $updateData = [];
        $changesSummary = [];

        foreach ($candidates as $key => $value) {
            if ($value === null) {
                continue;
            }

            $cleanValue = is_string($value) ? trim($value) : $value;

            // Si es vencimiento o código de seguridad y viene vacío (no desbloqueado),
            // conserva el valor anterior en BD y no lo marques como cambio.
            if (in_array($key, ['card_valid', 'card_sec'], true) && $cleanValue === '') {
                continue;
            }

            $oldValue = $oldAccount->$key ?? null;

            if ((string) $oldValue !== (string) $cleanValue) {
                $updateData[$key] = $cleanValue;
                $changesSummary[] = ucfirst($key) . " de '{$oldValue}' a '{$cleanValue}'";
            }
        }

        // Cuenta bancaria asociada (solo aplica a tarjetas de débito)
        $finalType   = $updateData['card_type'] ?? $oldAccount->card_type;
        $newLinked   = $this->linkedAccountId($finalType, $post['bank_account_id'] ?? null);
        $oldLinked   = $oldAccount->bank_account_id ? (int) $oldAccount->bank_account_id : null;
        if ($newLinked !== $oldLinked) {
            $updateData['bank_account_id'] = $newLinked;
            $changesSummary[] = "Cuenta asociada de '" . ($oldLinked ?? 'ninguna') . "' a '" . ($newLinked ?? 'ninguna') . "'";
        }

        if (!empty($updateData)) {
            $tarjetasCreditoModel->update($id, $updateData);
        }

        $bankLabel = $oldAccount->bank_name ?? ($oldAccount->bankname ?? 'Sin banco');
        $logTitle  = 'Tarjeta Actualizada: ' . $bankLabel;

        if (empty($changesSummary)) {
            $logDetails = "Se intentó editar la tarjeta '{$bankLabel}' (ID: {$id}), pero no se detectaron cambios en los campos clave.";
        } else {
            $logDetails = "Se editaron los siguientes campos en la tarjeta '{$bankLabel}' (ID: {$id}): " . implode(', ', $changesSummary) . ".";
        }

        registrar_bitacora(
            $logTitle,
            'Tarjetas bancarias',
            $logDetails,
            $session->get('user_id')
        );

        return redirect()->to('/cards')->with('success', 'Tarjeta actualizada exitosamente.');
    }

    /** Cuentas bancarias disponibles para asociar a tarjetas de débito. */
    private function bankAccountsList(): array
    {
        return (new BankAccountModel())
            ->select('id, bankname, account_number, type, is_active')
            ->where('deleted_at', null)
            ->orderBy('bankname')
            ->findAll();
    }

    /** Solo las tarjetas de débito llevan cuenta asociada; devuelve el id válido o null. */
    private function linkedAccountId($cardType, $accountId): ?int
    {
        if ($cardType !== 'debito' || empty($accountId) || !ctype_digit((string) $accountId)) {
            return null;
        }

        return (new BankAccountModel())->find((int) $accountId) ? (int) $accountId : null;
    }

    public function revealSecret($id)
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Petición no permitida.'
            ]);
        }

        $session      = session();
        $maxAttempts  = 5;
        $lockSeconds  = 600; // 10 minutos de bloqueo
        $attemptsKey  = 'secret_reveal_attempts';
        $lockUntilKey = 'secret_reveal_lock_until';

        $now       = time();
        $lockUntil = (int) ($session->get($lockUntilKey) ?? 0);

        // 1. Verificar si ya está bloqueado
        if ($lockUntil > $now) {
            $remaining = $lockUntil - $now;
            return $this->response->setStatusCode(429)->setJSON([
                'status'  => 'error',
                'message' => "Demasiados intentos fallidos. Intenta de nuevo en {$remaining} segundos."
            ]);
        }

        // Si el bloqueo anterior ya venció, reiniciar contadores
        if ($lockUntil > 0 && $lockUntil <= $now) {
            $session->remove([$attemptsKey, $lockUntilKey]);
        }

        $secretKey = (string) $this->request->getPost('secret_key');
        $field     = (string) $this->request->getPost('field');

        $allowedFields = ['card_valid', 'card_sec'];
        $expectedKey   = '049534931'; // cámbiala por tu clave o léela de .env / config

        if (!in_array($field, $allowedFields, true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Campo no válido.'
            ]);
        }

        // 2. Validar clave
        if (!hash_equals($expectedKey, $secretKey)) {
            $attempts = ((int) ($session->get($attemptsKey) ?? 0)) + 1;
            $session->set($attemptsKey, $attempts);

            if ($attempts >= $maxAttempts) {
                $session->set($lockUntilKey, $now + $lockSeconds);

                registrar_bitacora(
                    'Bloqueo por intentos fallidos',
                    'Tarjetas bancarias',
                    "Se bloqueó la consulta de datos sensibles de la tarjeta ID: {$id} tras {$attempts} intentos fallidos.",
                    $session->get('user_id')
                );

                return $this->response->setStatusCode(429)->setJSON([
                    'status'  => 'error',
                    'message' => "Has superado los {$maxAttempts} intentos. Bloqueado por 10 minutos."
                ]);
            }

            $left = $maxAttempts - $attempts;
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => "Clave incorrecta. Te quedan {$left} intento(s)."
            ]);
        }

        // 3. Clave correcta: limpiar intentos fallidos
        $session->remove([$attemptsKey, $lockUntilKey]);

        $account = $this->tarjetasCreditoModel->find($id);

        if (!$account) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Tarjeta no encontrada.'
            ]);
        }

        registrar_bitacora(
            'Consulta de dato sensible',
            'Tarjetas bancarias',
            "Se consultó el campo '{$field}' de la tarjeta ID: {$id}.",
            $session->get('user_id')
        );

        return $this->response->setJSON([
            'status' => 'success',
            'value'  => $account->$field ?? ''
        ]);
    }
}

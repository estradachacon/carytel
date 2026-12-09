<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\BankAccountModel;

class BankAccountController extends BaseController
{
    protected $bankAccountModel;

    public function __construct()
    {
        $this->bankAccountModel = new BankAccountModel();
    }
    public function index()
    {
        $chk = requerirPermiso('ver_cuentas_bancarias');
        if ($chk !== true) {
            return $chk;
        }

        $q       = trim($this->request->getGet('q') ?? '');
        $alpha   = trim($this->request->getGet('alpha') ?? '');
        $perPage = max(1, intval($this->request->getGet('perPage') ?? 10));

        $builder = $this->bankAccountModel
            ->select('id, bankname, holder_name, account_number, type, description, is_active, created_at, updated_at, deleted_at');

        if ($q !== '') {
            $builder = $builder
                ->groupStart()
                ->like('bankname', $q)
                ->orLike('account_number', $q)
                ->orLike('id', $q)
                ->groupEnd();
        }

        if ($alpha !== '') {
            $builder = $builder->like('bankname', $alpha, 'after');
        }

        $data = [
            'q'        => $q,
            'alpha'    => $alpha,
            'perPage'  => $perPage,
            'accounts' => $builder->paginate($perPage),
            'pager'    => $builder->pager,
        ];

        return view('bank_accounts/index', $data);
    }

    public function create()
    {
        $chk = requerirPermiso('crear_cuenta_bancaria');
        if ($chk !== true) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status'  => 'error',
                    'message' => 'No tienes permiso para crear cuentas bancarias.',
                ]);
            }
            return $chk;
        }

        $data = [
            'account_number' => $this->request->getPost('account_number'),
            'bankname'       => strtoupper(trim((string) $this->request->getPost('bank_name'))),
            'holder_name'    => trim((string) $this->request->getPost('holder_name')),
            'type'           => $this->request->getPost('account_type'),
            'description'    => $this->request->getPost('description'),
            'is_active'      => 1,
        ];

        if ($this->bankAccountModel->insert($data)) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => 'Cuenta bancaria creada exitosamente.',
            ]);
        }

        return $this->response->setStatusCode(422)->setJSON([
            'status'  => 'error',
            'message' => 'No se pudo guardar la cuenta bancaria.',
            'errors'  => $this->bankAccountModel->errors(),
        ]);
    }
    public function searchAjax()
    {
        $q = trim($this->request->getGet('q') ?? '');
        $perPage = (int)($this->request->getGet('perPage') ?? 10);

        $builder = $this->bankAccountModel;

        if ($q !== '') {
            $builder->groupStart()
                ->like('bankname', $q)
                ->orLike('id', $q)
                ->groupEnd();
        }

        $builder->orderBy('id', 'ASC');

        $accounts = $builder->paginate($perPage);

        $data = [
            'q'        => $q,
            'accounts' => $accounts,
            'pager'    => $builder->pager,
        ];

        return view('bank_accounts/_account_results', $data);
    }
    public function delete($id = null)
    {
        $chk = requerirPermiso('eliminar_cuenta_bancaria');
        if ($chk !== true) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'No tienes permiso para eliminar cuentas bancarias.',
            ]);
        }

        $id = (int) $this->request->getPost('id');

        if ($this->bankAccountModel->delete($id)) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => 'Cuenta bancaria eliminada exitosamente.',
            ]);
        }

        return $this->response->setStatusCode(422)->setJSON([
            'status'  => 'error',
            'message' => 'No se pudo eliminar la cuenta bancaria.',
            'errors'  => $this->bankAccountModel->errors(),
        ]);
    }
    public function edit($id)
    {
        $account = $this->bankAccountModel->find($id);

        if (!$account) {
            return redirect()->to('/bank-accounts')->with('error', 'Cuenta no encontrada.');
        }

        $data = [
            'accounts' => $account,
        ];

        return view('bank_accounts/edit', $data);
    }
    public function update($id)
    {
        helper(['form']);
        $session = session();
        $bankAccountModel = $this->bankAccountModel;

        // 1. Obtener los datos nuevos del formulario
        $newData = [
            'bankname'        => $this->request->getPost('bankname'),
            'holder_name' => trim((string) $this->request->getPost('holder_name')),
            'description' => $this->request->getPost('description'),
            'type'        => $this->request->getPost('type'),
            'account_number' => $this->request->getPost('account_number'),
            'is_active'   => $this->request->getPost('is_active'),
            // Interés diario capitalizado mensualmente y meta de ahorro
            'earns_interest'      => $this->request->getPost('earns_interest') ? 1 : 0,
            'interest_rate'       => $this->decimalOrNull($this->request->getPost('interest_rate')),
            'goal_amount'         => $this->decimalOrNull($this->request->getPost('goal_amount')),
            'goal_step'           => $this->decimalOrNull($this->request->getPost('goal_step')),
            'contribution_amount' => $this->decimalOrNull($this->request->getPost('contribution_amount')),
        ];

        $oldAccount = $bankAccountModel->find($id);

        if (!$oldAccount) {
            return redirect()->to('/bank-accounts')->with('error', 'Cuenta no encontrada.');
        }

        $bankAccountModel->update($id, $newData);

        $changesSummary = [];
        foreach ($newData as $key => $value) {
            if (property_exists($oldAccount, $key) && $oldAccount->$key != $value) {
                $changesSummary[] = ucfirst($key) . " de '{$oldAccount->$key}' a '{$value}'";
            }
        }

        $logTitle = 'Cuenta Actualizada: ' . $oldAccount->bankname;

        if (empty($changesSummary)) {
            $logDetails = "Se intentó editar la cuenta '{$oldAccount->bankname}' (ID: {$id}), pero no se detectaron cambios en los campos clave.";
        } else {
            $logDetails = "Se editaron los siguientes campos en la cuenta '{$oldAccount->bankname}' (ID: {$id}): " . implode(', ', $changesSummary) . ".";
        }

        registrar_bitacora(
            $logTitle,
            'Cuentas Bancarias',
            $logDetails,
            $session->get('user_id')
        );

        return redirect()->to('/bank-accounts')->with('success', 'Cuenta actualizada exitosamente.');
    }

    /** Convierte un número del formulario en decimal positivo o null si viene vacío. */
    private function decimalOrNull($value): ?string
    {
        $value = str_replace([',', '$', ' '], '', trim((string) $value));
        if ($value === '' || !is_numeric($value) || (float) $value <= 0) {
            return null;
        }
        return number_format((float) $value, 3, '.', '');
    }
}

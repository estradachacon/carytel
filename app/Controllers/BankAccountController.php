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
            ->select('id, bankname, account_number, type, description, is_active, created_at, updated_at, deleted_at');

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
            'type'           => $this->request->getPost('account_type'),
            'description'    => $this->request->getPost('descripcion'),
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
                ->like('name', $q)
                ->orLike('id', $q)
                ->groupEnd();
        }

        $builder->orderBy('id', 'DESC');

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
        if ($id === 1) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'No se puede eliminar esta cuenta bancaria.',
            ]);
        }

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
}

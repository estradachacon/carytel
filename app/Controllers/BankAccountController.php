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
        if ($chk !== true) return $chk;

        $q = trim($this->request->getGet('q') ?? '');
        $alpha = trim($this->request->getGet('alpha') ?? '');
        $perPage = intval($this->request->getGet('perPage') ?? 10);

        $builder = $this->bankAccountModel;

        if ($q !== '') {
            $builder = $builder
                ->groupStart()
                ->like('name', $q)
                ->orLike('id', $q)
                ->groupEnd();
        }

        if ($alpha !== '') {
            $builder = $builder->like('name', $alpha, 'after');
        }

        $data = [
            'q' => $q,
            'alpha' => $alpha,
            'perPage' => $perPage,
            'accounts' => $builder->paginate($perPage),
            'pager' => $builder->pager,
        ];

        return view('bank_accounts/index', $data);
    }
}

<?php

namespace App\Models;

use CodeIgniter\Model;

/** Controles (fondos) en los que se reparte el dinero de una cuenta bancaria. */
class AccountFundModel extends Model
{
    protected $table         = 'account_funds';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $returnType    = 'object';

    protected $allowedFields = [
        'bank_account_id',
        'name',
        'is_active',
    ];
}

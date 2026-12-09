<?php

namespace App\Models;

use CodeIgniter\Model;

class TarjetasCreditoModel extends Model
{
    protected $table      = 'cards';
    protected $primaryKey = 'id';

    protected $useTimestamps = true;
    protected $returnType    = 'object';

    protected $allowedFields = [
        'bank_name',
        'card_name',
        'propietary',
        'card_type',
        'card_number',
        'card_valid',
        'card_sec',
        'card_class',
        'bank_account_id',
        'credit_limit',
        'cut_day',
        'pay_day',
    ];
}

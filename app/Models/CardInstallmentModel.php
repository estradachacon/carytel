<?php

namespace App\Models;

use CodeIgniter\Model;

class CardInstallmentModel extends Model
{
    protected $table         = 'card_installments';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $returnType    = 'object';

    protected $allowedFields = [
        'card_id', 'operation_id', 'description', 'purchase_date',
        'total_amount', 'installments', 'paid_before', 'custom_amounts', 'user_id',
    ];
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class BankOperationModel extends Model
{
    protected $table         = 'bank_operations';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $returnType    = 'object';

    protected $allowedFields = [
        'operation_date',
        'kind',
        'description',
        'total_amount',
        'user_id',
    ];
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class BankAccountModel extends Model
{
    protected $table      = 'bank_accounts';
    protected $primaryKey = 'id';

    protected $useTimestamps = true;
    protected $returnType    = 'object';

    protected $allowedFields = [
        'bankname',
        'holder_name',
        'account_number',
        'type',
        'description',
        'is_active',
        'earns_interest',
        'interest_rate',
        'goal_amount',
        'goal_step',
        'contribution_amount',
        'created_at',
        'updated_at',
        'deleted_at'
    ];
}

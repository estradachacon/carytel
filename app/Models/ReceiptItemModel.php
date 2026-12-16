<?php

namespace App\Models;

use CodeIgniter\Model;

class ReceiptItemModel extends Model
{
    protected $table         = 'receipt_items';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $returnType    = 'object';

    protected $allowedFields = ['receipt_id', 'line_no', 'quantity', 'concept', 'unit_price', 'subtotal'];
}

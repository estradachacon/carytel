<?php

namespace App\Models;

use CodeIgniter\Model;

class FavoriteClientModel extends Model
{
    protected $table         = 'favorite_clients';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $returnType    = 'object';
    protected $allowedFields = ['name'];
}

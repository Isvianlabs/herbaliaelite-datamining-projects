<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionModel extends Model
{
    protected $table = 'transactions';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id', 'order_number', 'subtotal', 'discount', 'total_amount', 'bv_earned', 'status',
    ];
}

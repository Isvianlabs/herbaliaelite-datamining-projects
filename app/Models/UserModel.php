<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'name', 'email', 'password_hash', 'role', 'sponsor_id',
        'gender', 'current_cluster_id', 'total_purchase', 'order_frequency', 'active_downlines', 'bv_points', 'is_active',
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
}

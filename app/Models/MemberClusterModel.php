<?php

namespace App\Models;

use CodeIgniter\Model;

class MemberClusterModel extends Model
{
    protected $table = 'member_clusters';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'run_id', 'user_id', 'tier_id', 'total_purchase', 'order_frequency', 'active_downlines',
    ];
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class ClusterTierModel extends Model
{
    protected $table = 'cluster_tiers';
    protected $primaryKey = 'id';
    protected $allowedFields = ['name', 'reward_title', 'minimum_purchase'];
}

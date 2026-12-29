<?php

namespace App\Models;

use CodeIgniter\Model;

class RewardClaimModel extends Model
{
    protected $table = 'reward_claims';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id', 'tier_id', 'reward_title', 'status', 'reviewed_by', 'admin_note', 'reviewed_at',
    ];
}

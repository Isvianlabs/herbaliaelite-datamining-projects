<?php

namespace App\Models;

use CodeIgniter\Model;

class FpgrowthRuleModel extends Model
{
    protected $table = 'fpgrowth_rules';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'antecedent_product_id', 'consequent_product_id', 'support', 'confidence', 'lift_ratio', 'system_action',
    ];
}

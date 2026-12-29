<?php

namespace App\Models;

use CodeIgniter\Model;

class KmeansRunModel extends Model
{
    protected $table = 'kmeans_runs';
    protected $primaryKey = 'id';
    protected $allowedFields = ['cluster_count', 'silhouette_score', 'member_count', 'created_by'];
}

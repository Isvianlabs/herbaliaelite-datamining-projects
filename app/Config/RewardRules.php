<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class RewardRules extends BaseConfig
{
    public int $activationPurchase = 300000;
    public float $directBonusRate = 0.15;
    public int $directBonusMax = 250000;
    public int $villaValue = 2000000000;
    public int $requiredActiveDirects = 5;
    public int $requiredPersonalPurchase = 25000000;
    public int $requiredNetworkPurchase = 5000000000;
    public int $requiredNetworkBv = 2000000;
    public int $requiredAccountMonths = 18;
    public float $netMarginRate = 0.30;
    public float $rewardFundRate = 0.02;
    public float $fundCoverageRate = 1.20;
}

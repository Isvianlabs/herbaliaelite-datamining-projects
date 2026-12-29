<?php

namespace App\Controllers;

use App\Models\RewardClaimModel;
use App\Models\UserModel;
use Config\RewardRules;
use Throwable;

class Member extends BaseController
{
    public function dashboard()
    {
        $user = $this->currentUser();
        $db = db_connect();
        $user['cluster_number'] = (int) ($user['current_cluster_id'] ?? 1);
        $tier = $db->table('cluster_tiers')->select('id AS cluster_number, name, reward_title AS reward_description')
            ->where('id', $user['cluster_number'])->get()->getRowArray();
        $tiers = $db->table('cluster_tiers')
            ->select('id AS cluster_number, name, reward_title AS reward_description')
            ->orderBy('id')->get()->getResultArray();
        $claims = (new RewardClaimModel())->where('user_id', $user['id'])->findAll();
        $claimsByTier = [];
        foreach ($claims as $claim) {
            $claim['cluster_number'] = $claim['tier_id'];
            $claim['reward_description'] = $claim['reward_title'];
            $claimsByTier[$claim['tier_id']] = $claim;
        }
        $rewardEligibility = $this->rewardEligibility($user);

        return view('member/dashboard', [
            'user' => $user,
            'tier' => $tier,
            'tiers' => $tiers,
            'claims' => $claimsByTier,
            'rewardEligibility' => $rewardEligibility,
            'products' => $this->getProducts(),
            'categories' => $db->table('categories')->orderBy('id')->get()->getResultArray(),
            'recommendations' => $this->getRules(),
            'cartCount' => array_sum(session()->get('cart') ?? []),
        ]);
    }

    public function store()
    {
        $user = $this->currentUser();
        $categoryId = (int) $this->request->getGet('category');
        $builder = db_connect()->table('products p')
            ->select('p.*, p.bv AS bv_points, c.name AS category_name')
            ->join('categories c', 'c.id = p.category_id')->where('p.is_active', 1);
        if ($categoryId > 0) {
            $builder->where('p.category_id', $categoryId);
        }

        $products = $builder->orderBy('p.id')->get()->getResultArray();
        helper('text');
        foreach ($products as &$product) {
            $product['slug'] = url_title($product['name'], '-', true) . '-' . $product['id'];
        }
        unset($product);

        return view('member/store', [
            'user' => $user,
            'products' => $products,
            'categories' => db_connect()->table('categories')->orderBy('id')->get()->getResultArray(),
            'recommendations' => $this->getRules(),
            'cartCount' => array_sum(session()->get('cart') ?? []),
            'selectedCategory' => $categoryId,
        ]);
    }

    public function product(string $slug)
    {
        $user = $this->currentUser();
        helper('text');
        $id = (int) substr($slug, strrpos($slug, '-') + 1);
        $product = db_connect()->table('products p')
            ->select('p.*, p.bv AS bv_points, c.name AS category_name')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.id', $id)->where('p.is_active', 1)->get()->getRowArray();
        if ($product && url_title($product['name'], '-', true) . '-' . $product['id'] !== $slug) {
            $product = null;
        }
        if (! $product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }
        $recommendations = db_connect()->table('fpgrowth_rules r')
            ->select('r.*, a.name AS antecedent_name, c.name AS consequent_name')
            ->join('products a', 'a.id = r.antecedent_product_id')
            ->join('products c', 'c.id = r.consequent_product_id')
            ->groupStart()->where('r.antecedent_product_id', $product['id'])->orWhere('r.consequent_product_id', $product['id'])->groupEnd()
            ->orderBy('r.confidence', 'DESC')->limit(4)->get()->getResultArray();
        $recommendations = $this->decorateRules($recommendations);

        return view('member/product', [
            'user' => $user,
            'product' => $product,
            'recommendations' => $recommendations,
            'cartCount' => array_sum(session()->get('cart') ?? []),
        ]);
    }

    public function cart()
    {
        $user = $this->currentUser();
        $items = $this->cartItems();

        return view('member/cart', [
            'user' => $user,
            'items' => $items,
            'subtotal' => array_sum(array_column($items, 'line_total')),
            'cartCount' => array_sum(session()->get('cart') ?? []),
            'discountRate' => $this->voucherRate($user),
        ]);
    }

    public function addToCart(int $id)
    {
        $product = db_connect()->table('products')->where('id', $id)->where('is_active', 1)->get()->getRowArray();
        if (! $product || (int) $product['stock'] < 1) {
            return redirect()->back()->with('error', 'Produk tidak tersedia atau stok habis.');
        }
        $cart = session()->get('cart') ?? [];
        $cart[$id] = min(99, (int) ($cart[$id] ?? 0) + max(1, (int) $this->request->getPost('quantity')));
        session()->set('cart', $cart);

        return redirect()->back()->with('success', $product['name'] . ' ditambahkan ke keranjang.');
    }

    public function addBundle()
    {
        $productIds = $this->request->getPost('products');
        if (! \is_array($productIds) || \count($productIds) < 2) {
            return redirect()->back()->with('error', 'Paket rekomendasi tidak valid.');
        }
        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        $products = db_connect()->table('products')->where('is_active', 1)->whereIn('id', $productIds)->get()->getResultArray();
        if (\count($products) !== \count($productIds)) {
            return redirect()->back()->with('error', 'Salah satu produk paket tidak tersedia.');
        }
        $cart = session()->get('cart') ?? [];
        foreach ($products as $product) {
            if ((int) $product['stock'] < (int) ($cart[$product['id']] ?? 0) + 1) {
                return redirect()->back()->with('error', 'Stok ' . $product['name'] . ' tidak mencukupi.');
            }
        }
        foreach ($products as $product) {
            $cart[$product['id']] = (int) ($cart[$product['id']] ?? 0) + 1;
        }
        session()->set('cart', $cart);

        return redirect()->back()->with('success', 'Paket rekomendasi ditambahkan ke keranjang.');
    }

    public function updateCart()
    {
        $cart = session()->get('cart') ?? [];
        $quantities = $this->request->getPost('quantity');
        if (! \is_array($quantities)) {
            return redirect()->to('/member/cart')->with('error', 'Kuantitas keranjang tidak valid.');
        }
        foreach ($cart as $productId => $oldQuantity) {
            $quantity = filter_var($quantities[$productId] ?? $oldQuantity, FILTER_VALIDATE_INT);
            if ($quantity === false || $quantity < 1 || $quantity > 99) {
                return redirect()->to('/member/cart')->with('error', 'Kuantitas produk harus antara 1 hingga 99.');
            }
            $cart[$productId] = $quantity;
        }
        session()->set('cart', $cart);

        return redirect()->to('/member/cart')->with('success', 'Keranjang berhasil diperbarui.');
    }

    public function removeFromCart(int $id)
    {
        $cart = session()->get('cart') ?? [];
        unset($cart[$id]);
        session()->set('cart', $cart);

        return redirect()->to('/member/cart')->with('success', 'Produk dihapus dari keranjang.');
    }

    public function checkout()
    {
        $user = $this->currentUser();
        $cart = session()->get('cart') ?? [];
        if ($cart === []) {
            return redirect()->to('/member/cart')->with('error', 'Keranjang masih kosong.');
        }
        $items = $this->cartItems();
        if (\count($items) !== \count($cart)) {
            return redirect()->to('/member/cart')->with('error', 'Ada produk yang tidak lagi tersedia. Perbarui keranjang Anda.');
        }
        $requestedVoucher = (string) $this->request->getPost('voucher');
        $discountRate = $this->voucherRate($user, $requestedVoucher);
        $connection = db_connect();
        $connection->transBegin();

        try {
            $subtotal = 0.0;
            $bv = 0.0;
            foreach ($cart as $productId => $quantity) {
                $product = $connection->query(
                    'SELECT id, name, price, bv AS bv_points, stock FROM products WHERE id = ? AND is_active = 1 FOR UPDATE',
                    [(int) $productId]
                )->getRowArray();
                if (! $product || (int) $product['stock'] < (int) $quantity) {
                    throw new \RuntimeException('Stok produk ' . ($product['name'] ?? '') . ' tidak mencukupi.');
                }
                $subtotal += (float) $product['price'] * (int) $quantity;
                $bv += (float) $product['bv_points'] * (int) $quantity;
            }
            $discount = round($subtotal * $discountRate, 2);
            $total = $subtotal - $discount;
            $invoice = 'HE-' . date('ymdHis') . '-' . random_int(100, 999);
            $connection->table('transactions')->insert([
                'user_id' => (int) $user['id'],
                'order_number' => $invoice,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $total,
                'bv_earned' => $bv,
                'status' => 'paid',
            ]);
            $transactionId = (int) $connection->insertID();
            foreach ($cart as $productId => $quantity) {
                $product = $connection->query(
                    'SELECT price, bv FROM products WHERE id = ?',
                    [(int) $productId]
                )->getRowArray();
                $connection->table('transaction_details')->insert([
                    'transaction_id' => $transactionId,
                    'product_id' => (int) $productId,
                    'quantity' => (int) $quantity,
                    'unit_price' => (float) $product['price'],
                    'bv_earned' => (float) $product['bv'] * (int) $quantity,
                    'status' => 'paid',
                ]);
                $connection->table('products')->where('id', (int) $productId)
                    ->set('stock', 'stock - ' . (int) $quantity, false)->update();
            }
            $connection->table('users')->where('id', (int) $user['id'])
                ->set('total_purchase', 'total_purchase + ' . $subtotal, false)
                ->set('order_frequency', 'order_frequency + 1', false)
                ->set('bv_points', 'bv_points + ' . $bv, false)->update();
            // Bonus direct: hanya pembelian lunas pertama milik member yang punya sponsor
            $sponsor = $connection->table('users')->where('id', (int) ($user['sponsor_id'] ?? 0))
                ->where('role', 'member')->where('is_active', 1)->get()->getRowArray();
            $rules = new RewardRules();
            $before = (float) ($user['total_purchase'] ?? 0);
            $justActivated = $before < $rules->activationPurchase && $before + $subtotal >= $rules->activationPurchase;
            if ($sponsor && $justActivated && (float) $sponsor['total_purchase'] >= $rules->activationPurchase) {
                $paid = (float) ($connection->table('transactions')->selectSum('total_amount')
                    ->where('user_id', (int) $user['id'])->where('status', 'paid')->get()->getRow()->total_amount ?? 0);
                $connection->table('referral_bonuses')->insert([
                    'sponsor_id' => (int) $sponsor['id'],
                    'referred_id' => (int) $user['id'],
                    'transaction_id' => $transactionId,
                    'amount' => min($rules->directBonusMax, floor($paid * $rules->directBonusRate)),
                ]);
            }
            if (! $connection->transStatus()) {
                throw new \RuntimeException('Transaksi database tidak dapat disimpan.');
            }
            $connection->transCommit();
            session()->remove('cart');

            return redirect()->to('/member/orders')->with('success', 'Checkout berhasil. Nomor invoice: ' . $invoice);
        } catch (Throwable $error) {
            $connection->transRollback();
            log_message('error', 'Checkout failed for user {user}: {message}', [
                'user' => (int) $user['id'],
                'message' => $error->getMessage(),
            ]);

            return redirect()->to('/member/cart')->with('error', $error->getMessage());
        }
    }

    public function orders()
    {
        $user = $this->currentUser();
        $rows = db_connect()->table('transactions')->select('transactions.*, order_number AS invoice_number')
            ->where('user_id', (int) $user['id'])
            ->orderBy('id', 'DESC')->get()->getResultArray();
        foreach ($rows as &$row) {
            $row['items'] = db_connect()->table('transaction_details d')
                ->select('d.*, (d.quantity * d.unit_price) AS subtotal, p.name AS product_name', false)->join('products p', 'p.id = d.product_id')
                ->where('d.transaction_id', (int) $row['id'])->get()->getResultArray();
        }
        unset($row);

        return view('member/orders', ['user' => $user, 'orders' => $rows, 'cartCount' => array_sum(session()->get('cart') ?? [])]);
    }

    public function network()
    {
        $user = $this->currentUser();
        $db = db_connect();
        $tiers = $db->table('cluster_tiers')
            ->select('id, name, reward_title')
            ->orderBy('id')->get()->getResultArray();
        $tierNames = array_column($tiers, 'name', 'id');

        $direct = $db->table('users')
            ->select('id, name, email, sponsor_id, current_cluster_id, total_purchase, order_frequency, active_downlines')
            ->where('role', 'member')->where('sponsor_id', (int) $user['id'])
            ->orderBy('total_purchase', 'DESC')->orderBy('name', 'ASC')->get()->getResultArray();

        $branches = [];
        $networkPurchase = 0.0;
        $networkCount = 0;
        $clusterGroups = [1 => [], 2 => [], 3 => [], 4 => [], 5 => []];
        foreach ($direct as $member) {
            $memberId = (int) $member['id'];
            $branch = $this->buildNetworkBranch(
                $memberId,
                $member,
                $tierNames,
                $db,
                $user['name'],
                1,
                $clusterGroups,
                $networkPurchase,
                $networkCount
            );
            $branches[] = $branch;
        }

        $root = $this->decorateNetworkMember($user, $tierNames);
        $root['tier_name'] = 'Crown Director';

        return view('member/network', [
            'bonuses' => $db->table('referral_bonuses b')->select('b.*, u.name AS referred_name')
                ->join('users u', 'u.id = b.referred_id')->where('b.sponsor_id', (int) $user['id'])
                ->orderBy('b.id', 'DESC')->get()->getResultArray(),
            'user' => $user,
            'root' => $root,
            'branches' => $branches,
            'clusterGroups' => $clusterGroups,
            'networkPurchase' => $networkPurchase,
            'networkCount' => $networkCount,
            'cartCount' => array_sum(session()->get('cart') ?? []),
        ]);
    }

    public function claimReward(int $clusterNumber)
    {
        $user = $this->currentUser();
        $minimum = (new RewardRules())->activationPurchase;
        if ((float) ($user['total_purchase'] ?? 0) < $minimum) {
            return redirect()->to('/member/dashboard')->with('error', 'Reward bisa diklaim setelah total belanja mencapai Rp ' . number_format($minimum, 0, ',', '.') . '.');
        }
        $maxCluster = (int) ($user['current_cluster_id'] ?? 1);
        if ($clusterNumber < 1 || $clusterNumber > 5 || $clusterNumber > $maxCluster) {
            return redirect()->to('/member/dashboard')->with('error', 'Milestone ini belum terbuka untuk akun Anda.');
        }
        if ($clusterNumber === 5) {
            $eligibility = $this->rewardEligibility($user);
            if (! $eligibility['eligible']) {
                return redirect()->to('/member/dashboard')
                    ->with('error', 'Klaim Villa belum memenuhi seluruh syarat kelayakan dan dana cadangan perusahaan.');
            }
        }
        $model = new RewardClaimModel();
        $existing = $model->where('user_id', (int) $user['id'])->where('tier_id', $clusterNumber)
            ->whereIn('status', ['pending', 'approved', 'delivered'])->first();
        if ($existing) {
            return redirect()->to('/member/dashboard')->with('error', 'Klaim milestone ini sudah tercatat.');
        }
        $tier = db_connect()->table('cluster_tiers')->where('id', $clusterNumber)->get()->getRowArray();
        if (! $tier) {
            return redirect()->to('/member/dashboard')->with('error', 'Data milestone tidak ditemukan.');
        }
        $model->insert([
            'user_id' => (int) $user['id'],
            'tier_id' => $clusterNumber,
            'reward_title' => $tier['reward_title'],
            'status' => 'pending',
        ]);

        return redirect()->to('/member/dashboard')->with('success', 'Klaim reward dikirim dan menunggu persetujuan admin.');
    }

    private function currentUser(): array
    {
        $user = (new UserModel())->find((int) session()->get('user_id'));
        if (! $user || $user['role'] !== 'member') {
            session()->destroy();
            redirect()->to('/login')->send();
            exit;
        }

        return $user;
    }

    private function getProducts(): array
    {
        $products = db_connect()->table('products p')->select('p.*, p.bv AS bv_points, c.name AS category_name')
            ->join('categories c', 'c.id = p.category_id')->where('p.is_active', 1)
            ->orderBy('p.id')->get()->getResultArray();
        helper('text');
        foreach ($products as &$product) {
            $product['slug'] = url_title($product['name'], '-', true) . '-' . $product['id'];
        }
        unset($product);

        return $products;
    }

    private function getRules(): array
    {
        $rules = db_connect()->table('fpgrowth_rules r')
            ->select('r.*, a.name AS antecedent_name, c.name AS consequent_name')
            ->join('products a', 'a.id = r.antecedent_product_id')
            ->join('products c', 'c.id = r.consequent_product_id')
            ->orderBy('r.confidence', 'DESC')->limit(4)->get()->getResultArray();

        return $this->decorateRules($rules);
    }

    private function decorateRules(array $rules): array
    {
        helper('text');
        foreach ($rules as &$rule) {
            $rule['antecedent_slug'] = url_title($rule['antecedent_name'], '-', true) . '-' . $rule['antecedent_product_id'];
            $rule['consequent_slug'] = url_title($rule['consequent_name'], '-', true) . '-' . $rule['consequent_product_id'];
        }
        unset($rule);

        return $rules;
    }

    private function decorateNetworkMember(array $member, array $tierNames): array
    {
        $cluster = (int) ($member['current_cluster_id'] ?? 1);
        $cluster = $cluster >= 1 && $cluster <= 5 ? $cluster : 1;
        $member['cluster_number'] = $cluster;
        $member['tier_name'] = $tierNames[$cluster] ?? 'Passive Member';

        return $member;
    }

    private function rewardEligibility(array $user): array
    {
        $rules = new RewardRules();
        $db = db_connect();
        $directCount = $db->table('users')
            ->where('role', 'member')
            ->where('sponsor_id', (int) $user['id'])
            ->where('is_active', 1)
            ->countAllResults();

        $network = $this->networkTotals($db, (int) $user['id']);
        $accountMonths = 0;
        if (! empty($user['created_at'])) {
            $created = strtotime((string) $user['created_at']);
            if ($created !== false) {
                $accountMonths = (int) floor((time() - $created) / 2629800);
                $accountMonths = max(0, $accountMonths);
            }
        }

        $paidRevenue = (float) $db->table('transactions')
            ->selectSum('total_amount')->where('status', 'paid')->get()->getRowArray()['total_amount'];
        $requiredFund = $rules->villaValue * $rules->fundCoverageRate;
        $rewardFund = $paidRevenue * $rules->netMarginRate * $rules->rewardFundRate;

        $checks = [
            'cluster' => [
                'label' => 'Klaster 5 Crown Director',
                'value' => (int) ($user['current_cluster_id'] ?? 0),
                'target' => 5,
                'passed' => (int) ($user['current_cluster_id'] ?? 0) >= 5,
            ],
            'direct' => [
                'label' => '5 Direct Aktif',
                'value' => $directCount,
                'target' => $rules->requiredActiveDirects,
                'passed' => $directCount >= $rules->requiredActiveDirects,
            ],
            'personal' => [
                'label' => 'Pembelian Pribadi',
                'value' => (float) ($user['total_purchase'] ?? 0),
                'target' => $rules->requiredPersonalPurchase,
                'passed' => (float) ($user['total_purchase'] ?? 0) >= $rules->requiredPersonalPurchase,
            ],
            'network' => [
                'label' => 'Omzet Jaringan',
                'value' => $network['purchase'],
                'target' => $rules->requiredNetworkPurchase,
                'passed' => $network['purchase'] >= $rules->requiredNetworkPurchase,
            ],
            'bv' => [
                'label' => 'BV Jaringan',
                'value' => $network['bv'],
                'target' => $rules->requiredNetworkBv,
                'passed' => $network['bv'] >= $rules->requiredNetworkBv,
            ],
            'account' => [
                'label' => 'Masa Aktif',
                'value' => $accountMonths,
                'target' => $rules->requiredAccountMonths,
                'passed' => $accountMonths >= $rules->requiredAccountMonths,
            ],
            'fund' => [
                'label' => 'Dana Cadangan Villa',
                'value' => $rewardFund,
                'target' => $requiredFund,
                'passed' => $rewardFund >= $requiredFund,
            ],
        ];

        $passedCount = 0;
        foreach ($checks as $check) {
            if ($check['passed']) {
                $passedCount++;
            }
        }

        return [
            'eligible' => $passedCount === count($checks),
            'passedCount' => $passedCount,
            'totalCount' => count($checks),
            'progress' => (int) round($passedCount / count($checks) * 100),
            'checks' => $checks,
            'villaValue' => $rules->villaValue,
        ];
    }

    private function networkTotals($db, int $memberId): array
    {
        $purchase = 0.0;
        $bv = 0.0;
        $children = $db->table('users')
            ->select('id, total_purchase, bv_points')
            ->where('role', 'member')
            ->where('sponsor_id', $memberId)
            ->get()->getResultArray();
        foreach ($children as $child) {
            $purchase += (float) $child['total_purchase'];
            $bv += (float) $child['bv_points'];
            $sub = $this->networkTotals($db, (int) $child['id']);
            $purchase += $sub['purchase'];
            $bv += $sub['bv'];
        }

        return ['purchase' => $purchase, 'bv' => $bv];
    }

    private function buildNetworkBranch(
        int $memberId,
        array $member,
        array $tierNames,
        $db,
        string $uplineName,
        int $depth,
        array &$clusterGroups,
        float &$networkPurchase,
        int &$networkCount
    ): array {
        $branch = $this->decorateNetworkMember($member, $tierNames);
        $branch['upline_name'] = $uplineName;
        $branch['depth'] = $depth;
        $networkPurchase += (float) $member['total_purchase'];
        $networkCount++;
        $clusterGroups[$branch['cluster_number']][] = $branch;

        $children = $db->table('users')
            ->select('id, name, email, sponsor_id, current_cluster_id, total_purchase, order_frequency, active_downlines')
            ->where('role', 'member')->where('sponsor_id', $memberId)
            ->orderBy('total_purchase', 'DESC')->orderBy('name', 'ASC')->get()->getResultArray();

        $branch['children'] = [];
        foreach ($children as $child) {
            $childBranch = $this->buildNetworkBranch(
                (int) $child['id'],
                $child,
                $tierNames,
                $db,
                $member['name'],
                $depth + 1,
                $clusterGroups,
                $networkPurchase,
                $networkCount
            );
            $branch['children'][] = $childBranch;
        }

        return $branch;
    }

    private function countNetworkDescendants($db, int $memberId): int
    {
        $children = $db->table('users')
            ->select('id')->where('role', 'member')->where('sponsor_id', $memberId)
            ->get()->getResultArray();
        $count = count($children);
        foreach ($children as $child) {
            $count += $this->countNetworkDescendants($db, (int) $child['id']);
        }

        return $count;
    }

    private function sumNetworkPurchase($db, int $memberId): float
    {
        $children = $db->table('users')
            ->select('id, total_purchase')->where('role', 'member')->where('sponsor_id', $memberId)
            ->get()->getResultArray();
        $purchase = 0.0;
        foreach ($children as $child) {
            $purchase += (float) $child['total_purchase'];
            $purchase += $this->sumNetworkPurchase($db, (int) $child['id']);
        }

        return $purchase;
    }

    private function cartItems(): array
    {
        $cart = session()->get('cart') ?? [];
        if ($cart === []) {
            return [];
        }
        $items = db_connect()->table('products')->select('id, name, price, bv AS bv_points, stock')
            ->where('is_active', 1)->whereIn('id', array_map('intval', array_keys($cart)))
            ->get()->getResultArray();
        foreach ($items as &$item) {
            $item['quantity'] = (int) $cart[$item['id']];
            $item['line_total'] = (float) $item['price'] * $item['quantity'];
        }
        unset($item);

        return $items;
    }

    private function voucherRate(array $user, ?string $voucher = null): float
    {
        $cluster = (int) ($user['current_cluster_id'] ?? 1);
        if ($voucher === 'none') {
            return 0.0;
        }
        if ($voucher === 'HE10' && $cluster >= 1) {
            return 0.10;
        }
        if ($voucher === 'HE25' && $cluster >= 2) {
            return 0.25;
        }

        return $cluster >= 2 ? 0.25 : 0.10;
    }
}

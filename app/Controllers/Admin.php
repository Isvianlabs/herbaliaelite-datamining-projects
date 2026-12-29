<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Models\RewardClaimModel;
use App\Models\UserModel;
use Config\RewardRules;
use CodeIgniter\I18n\Time;
use Throwable;

class Admin extends BaseController
{
    public function dashboard()
    {
        $db = db_connect();
        $latestRun = $db->table('kmeans_runs')
            ->select('id, cluster_count AS k, silhouette_score, member_count, created_at AS run_at')
            ->orderBy('id', 'DESC')->get()->getRowArray();
        $claims = $db->table('reward_claims r')
            ->select('r.*, r.tier_id AS cluster_number, r.reward_title AS reward_description, u.name AS member_name, u.email, t.name AS tier_name')
            ->join('users u', 'u.id = r.user_id')
            ->join('cluster_tiers t', 't.id = r.tier_id')
            ->orderBy("FIELD(r.status, 'pending', 'approved', 'rejected', 'delivered')", '', false)
            ->orderBy('r.created_at', 'DESC')->get()->getResultArray();
        $rules = $db->table('fpgrowth_rules r')
            ->select("r.*, CASE r.system_action WHEN 'member_store' THEN 'Aktif di Member Store' WHEN 'bundle' THEN 'Paket Bundling Hemat' WHEN 'cross_sell' THEN 'Cross-Sell Checkout' ELSE r.system_action END AS action_label, a.name AS antecedent_name, c.name AS consequent_name", false)
            ->join('products a', 'a.id = r.antecedent_product_id')
            ->join('products c', 'c.id = r.consequent_product_id')
            ->orderBy('r.confidence', 'DESC')->limit(12)->get()->getResultArray();
        $distribution = $db->table('users')
            ->select('current_cluster_id AS cluster_number, COUNT(*) AS member_count')
            ->where('role', 'member')->groupBy('current_cluster_id')->get()->getResultArray();
        $chartPoints = $db->table('member_clusters mc')
            ->select('mc.tier_id AS cluster_number, mc.total_purchase, mc.active_downlines')
            ->join('kmeans_runs kr', 'kr.id = mc.run_id')
            ->where('kr.id', (int) ($latestRun['id'] ?? 0))->get()->getResultArray();
        $clusterNames = $db->table('cluster_tiers')
            ->select('id AS cluster_number, name, reward_title AS reward_description')
            ->orderBy('id')->get()->getResultArray();

        return view('admin/dashboard', [
            'memberCount'     => $db->table('users')->where('role', 'member')->where('is_active', 1)->countAllResults(),
            'transactionCount'=> $db->table('transactions')->where('status', 'paid')->countAllResults(),
            'latestRun'       => $latestRun,
            'ruleCount'       => $db->table('fpgrowth_rules')->countAllResults(),
            'pendingCount'    => $db->table('reward_claims')->where('status', 'pending')->countAllResults(),
            'claims'          => $claims,
            'rules'           => $rules,
            'distribution'    => array_column($distribution, 'member_count', 'cluster_number'),
            'chartPoints'     => $chartPoints,
            'clusterNames'    => $clusterNames,
        ]);
    }

    public function runKmeans()
    {
        return $this->runMining('/api/run-kmeans', 'K-Means');
    }

    public function runFpgrowth()
    {
        return $this->runMining('/api/run-fpgrowth', 'FP-Growth');
    }

        private function runMining(string $endpoint, string $label)
    {
        try {
            $client = service('curlrequest', [
                'timeout'     => 120,
                'http_errors' => false,
            ]);
            $response = $client->post(rtrim(env('ML_SERVICE_URL', 'http://127.0.0.1:8000'), '/') . $endpoint);
            $payload = json_decode($response->getBody(), true);
            if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
                $message = \is_array($payload) ? ($payload['detail'] ?? 'Layanan data mining menolak permintaan.') : 'Layanan data mining menolak permintaan.';
                return redirect()->back()->with('error', $message);
            }
            if (! \is_array($payload)) {
                return redirect()->back()->with('error', 'Layanan data mining mengembalikan respons yang tidak valid.');
            }

            unset($payload['clusters']);

            return redirect()->to('/admin/dashboard')
                ->with('success', $label . ' berhasil dijalankan.')
                ->with('mining_result', $payload);
        } catch (Throwable $error) {
            log_message('error', 'ML service request failed: {message}', ['message' => $error->getMessage()]);

            return redirect()->back()->with('error', 'Layanan data mining tidak dapat dihubungi. Pastikan FastAPI berjalan pada port 8000.');
        }
    }

    public function members()
    {
        $db = db_connect();
        $q = trim((string) $this->request->getGet('q'));
        $memberModel = (new UserModel())->where('role', 'member')->where('is_active', 1);
        if ($q !== '') {
            $memberModel->groupStart()->like('name', $q)->orLike('email', $q)->groupEnd();
        }

        $pager = $this->pageInfo($memberModel->countAllResults(false));

        return view('admin/members', [
            'q' => $q,
            'pager' => $pager,
            'members' => $memberModel->orderBy('name')->orderBy('id')->findAll($pager['perPage'], $pager['offset']),
            'sponsors' => (new UserModel())->where('role', 'member')->where('is_active', 1)->orderBy('name')->findAll(),
            'tiers' => $db->table('cluster_tiers')->select('id, name')->orderBy('id')->get()->getResultArray(),
        ]);
    }

    public function createMember()
    {
        $rules = [
            'name' => 'required|min_length[2]|max_length[120]',
            'email' => 'required|valid_email|is_unique[users.email]',
            'gender' => 'required|in_list[male,female]',
            'sponsor_id' => 'permit_empty|is_natural',
            'current_cluster_id' => 'permit_empty|in_list[1,2,3,4,5]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $sponsorId = (int) $this->request->getPost('sponsor_id');
        if ($sponsorId > 0 && ! (new UserModel())->where('role', 'member')->where('total_purchase >=', (new RewardRules())->activationPurchase)->find($sponsorId)) {
            return redirect()->back()->withInput()->with('error', 'Sponsor harus member aktif.');
        }
        $clusterId = (int) $this->request->getPost('current_cluster_id');
        (new UserModel())->insert([
            'name' => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'password_hash' => password_hash('password123', PASSWORD_BCRYPT),
            'role' => 'member',
            'sponsor_id' => $sponsorId > 0 ? $sponsorId : null,
            'gender' => (string) $this->request->getPost('gender'),
            'current_cluster_id' => $clusterId > 0 ? $clusterId : null,
            'active_downlines' => 0,
            'is_active' => 1,
        ]);

        return redirect()->back()->with('success', 'Member berhasil dibuat. Kata sandi awal: password123.');
    }

    public function updateMember(int $id)
    {
        $model = new UserModel();
        $member = $model->where('role', 'member')->find($id);
        if (! $member) {
            return redirect()->back()->with('error', 'Member tidak ditemukan.');
        }
        $rules = [
            'name' => 'required|min_length[2]|max_length[120]',
            'email' => 'required|valid_email|is_unique[users.email,id,' . $id . ']',
            'gender' => 'required|in_list[male,female]',
            'sponsor_id' => 'permit_empty|is_natural',
            'current_cluster_id' => 'permit_empty|in_list[1,2,3,4,5]',
            'active_downlines' => 'permit_empty|is_natural',
            'total_purchase' => 'permit_empty|decimal',
            'bv_points' => 'permit_empty|decimal',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $sponsorId = (int) $this->request->getPost('sponsor_id');
        if ($sponsorId === $id) {
            return redirect()->back()->withInput()->with('error', 'Member tidak boleh menjadi sponsor dirinya sendiri.');
        }
        if ($sponsorId > 0 && ! (new UserModel())->where('role', 'member')->find($sponsorId)) {
            return redirect()->back()->withInput()->with('error', 'Direct/sponsor member tidak ditemukan.');
        }
        $clusterId = (int) $this->request->getPost('current_cluster_id');
        $model->update($id, [
            'name' => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'gender' => (string) $this->request->getPost('gender'),
            'sponsor_id' => $sponsorId > 0 ? $sponsorId : null,
            'current_cluster_id' => $clusterId > 0 ? $clusterId : null,
            'active_downlines' => (int) $this->request->getPost('active_downlines'),
            'total_purchase' => (float) $this->request->getPost('total_purchase'),
            'bv_points' => (float) $this->request->getPost('bv_points'),
        ]);

        return redirect()->back()->with('success', 'Data member berhasil diperbarui.');
    }

    public function deleteMember(int $id)
    {
        try {
            (new UserModel())->where('role', 'member')->delete($id);
        } catch (Throwable $error) {
            log_message('error', 'Member deletion failed: {message}', ['message' => $error->getMessage()]);

            return redirect()->back()->with('error', 'Member tidak dapat dihapus karena masih memiliki transaksi atau klaim reward.');
        }

        return redirect()->back()->with('success', 'Member berhasil dihapus.');
    }

    public function products()
    {
        $db = db_connect();

        $q = trim((string) $this->request->getGet('q'));
        $builder = $db->table('products p')->select('p.*, p.bv AS bv_points, c.name AS category_name')
            ->join('categories c', 'c.id = p.category_id');
        if ($q !== '') {
            $builder->groupStart()->like('p.name', $q)->orLike('c.name', $q)->groupEnd();
        }
        $products = $builder->orderBy('p.id')->get()->getResultArray();
        helper('text');
        foreach ($products as &$product) {
            $product['slug'] = url_title($product['name'], '-', true) . '-' . $product['id'];
        }
        unset($product);

        return view('admin/products', [
            'q' => $q,
            'products' => $products,
            'categories' => (new CategoryModel())->orderBy('id')->findAll(),
        ]);
    }

    public function createProduct()
    {
        $rules = [
            'name' => 'required|min_length[2]|max_length[160]',
            'category_id' => 'required|is_natural_no_zero',
            'price' => 'required|decimal|greater_than[0]',
            'bv_points' => 'required|decimal|greater_than_equal_to[0]',
            'stock' => 'required|is_natural',
            'description' => 'required',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $name = trim((string) $this->request->getPost('name'));
        helper('text');
        (new ProductModel())->insert([
            'name' => $name,
            'category_id' => (int) $this->request->getPost('category_id'),
            'description' => trim((string) $this->request->getPost('description')),
            'price' => (float) $this->request->getPost('price'),
            'bv' => (float) $this->request->getPost('bv_points'),
            'stock' => (int) $this->request->getPost('stock'),
            'is_active' => 1,
        ]);

        return redirect()->back()->with('success', 'Produk berhasil ditambahkan.');
    }

    public function updateProduct(int $id)
    {
        $model = new ProductModel();
        if (! $model->find($id)) {
            return redirect()->back()->with('error', 'Produk tidak ditemukan.');
        }
        $rules = [
            'name' => 'required|min_length[2]|max_length[160]',
            'category_id' => 'required|is_natural_no_zero',
            'price' => 'required|decimal|greater_than[0]',
            'bv_points' => 'required|decimal|greater_than_equal_to[0]',
            'stock' => 'required|is_natural',
            'description' => 'required',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $model->update($id, [
            'name' => trim((string) $this->request->getPost('name')),
            'category_id' => (int) $this->request->getPost('category_id'),
            'description' => trim((string) $this->request->getPost('description')),
            'price' => (float) $this->request->getPost('price'),
            'bv' => (float) $this->request->getPost('bv_points'),
            'stock' => (int) $this->request->getPost('stock'),
        ]);

        return redirect()->back()->with('success', 'Produk berhasil diperbarui.');
    }

    public function deleteProduct(int $id)
    {
        try {
            (new ProductModel())->delete($id);
        } catch (Throwable $error) {
            log_message('error', 'Product deletion failed: {message}', ['message' => $error->getMessage()]);

            return redirect()->back()->with('error', 'Produk tidak dapat dihapus karena sudah tercatat pada transaksi.');
        }

        return redirect()->back()->with('success', 'Produk berhasil dihapus.');
    }

    public function transactions()
    {
        $q = trim((string) $this->request->getGet('q'));
        $builder = db_connect()->table('transactions t')
            ->select('t.*, t.order_number AS invoice_number, u.name AS member_name, u.email')
            ->join('users u', 'u.id = t.user_id');
        if ($q !== '') {
            $builder->groupStart()->like('t.order_number', $q)->orLike('u.name', $q)->orLike('u.email', $q)->groupEnd();
        }
        $pager = $this->pageInfo($builder->countAllResults(false));
        $rows = $builder->orderBy('t.id', 'DESC')->limit($pager['perPage'], $pager['offset'])->get()->getResultArray();

        return view('admin/transactions', ['transactions' => $rows, 'q' => $q, 'pager' => $pager]);
    }

    public function bonuses()
    {
        $builder = db_connect()->table('referral_bonuses b')
            ->select('b.*, s.name AS sponsor_name, u.name AS referred_name, t.order_number, t.total_amount')
            ->join('users s', 's.id = b.sponsor_id')->join('users u', 'u.id = b.referred_id')
            ->join('transactions t', 't.id = b.transaction_id');
        $pager = $this->pageInfo($builder->countAllResults(false));

        return view('admin/bonuses', [
            'pager' => $pager,
            'bonuses' => $builder->orderBy('b.id', 'DESC')->limit($pager['perPage'], $pager['offset'])->get()->getResultArray(),
        ]);
    }

    public function updateBonus(int $id, string $status)
    {
        $db = db_connect();
        $builder = $db->table('referral_bonuses')->where('id', $id)->where('status', 'pending');
        if ($status === 'paid') {
            $builder->where("transaction_id IN (SELECT id FROM transactions WHERE status = 'paid')", null, false);
        }
        $builder->update(['status' => $status, 'reviewed_by' => (int) session()->get('user_id'), 'reviewed_at' => Time::now()->toDateTimeString()]);

        return $db->affectedRows() > 0
            ? redirect()->back()->with('success', 'Status bonus diperbarui.')
            : redirect()->back()->with('error', 'Bonus sudah diproses atau transaksinya tidak lunas.');
    }

    private function pageInfo(int $total): array
    {
        $perPage = (int) $this->request->getGet('per_page');
        if (! \in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, (int) $this->request->getGet('page')));

        return ['total' => $total, 'perPage' => $perPage, 'pages' => $pages, 'page' => $page, 'offset' => ($page - 1) * $perPage];
    }

    public function updateReward(int $id, string $action)
    {
        $allowed = ['approve', 'deliver', 'reject'];
        if (! \in_array($action, $allowed, true)) {
            return redirect()->back()->with('error', 'Aksi reward tidak dikenal.');
        }
        $claim = (new RewardClaimModel())->find($id);
        if (! $claim) {
            return redirect()->back()->with('error', 'Klaim reward tidak ditemukan.');
        }
        if ($action === 'deliver' && ((int) $claim['tier_id'] !== 5 || $claim['status'] !== 'approved')) {
            return redirect()->back()->with('error', 'Penyerahan hanya dapat dicatat untuk klaim Villa yang sudah disetujui.');
        }
        if ($action === 'approve' && (int) $claim['tier_id'] === 5) {
            $member = (new UserModel())->find((int) $claim['user_id']);
            if (! $member || ! $this->rewardEligible($member)) {
                return redirect()->back()->with('error', 'Klaim Villa ditolak oleh sistem karena syarat kelayakan belum terpenuhi.');
            }
        }
        if ($action !== 'deliver' && $claim['status'] !== 'pending') {
            return redirect()->back()->with('error', 'Klaim ini sudah diproses sebelumnya.');
        }
        $status = ['approve' => 'approved', 'deliver' => 'delivered', 'reject' => 'rejected'][$action];
        (new RewardClaimModel())->update($id, [
            'status' => $status,
            'reviewed_by' => (int) session()->get('user_id'),
            'reviewed_at' => Time::now()->toDateTimeString(),
        ]);

        return redirect()->back()->with('success', 'Status klaim berhasil diperbarui.');
    }

    private function rewardEligible(array $member): bool
    {
        $rules = new RewardRules();
        $db = db_connect();

        if ((int) ($member['current_cluster_id'] ?? 0) < 5) {
            return false;
        }
        $directCount = $db->table('users')
            ->where('role', 'member')
            ->where('sponsor_id', (int) $member['id'])
            ->where('is_active', 1)
            ->countAllResults();
        if ($directCount < $rules->requiredActiveDirects) {
            return false;
        }
        if ((float) ($member['total_purchase'] ?? 0) < $rules->requiredPersonalPurchase) {
            return false;
        }

        $network = $this->rewardNetworkTotals($db, (int) $member['id']);
        if ($network['purchase'] < $rules->requiredNetworkPurchase || $network['bv'] < $rules->requiredNetworkBv) {
            return false;
        }

        $created = strtotime((string) ($member['created_at'] ?? ''));
        if ($created === false || (int) floor((time() - $created) / 2629800) < $rules->requiredAccountMonths) {
            return false;
        }

        $paidRevenueRow = $db->table('transactions')
            ->selectSum('total_amount')->where('status', 'paid')->get()->getRowArray();
        $paidRevenue = (float) ($paidRevenueRow['total_amount'] ?? 0);
        $rewardFund = $paidRevenue * $rules->netMarginRate * $rules->rewardFundRate;
        $requiredFund = $rules->villaValue * $rules->fundCoverageRate;

        return $rewardFund >= $requiredFund;
    }

    private function rewardNetworkTotals($db, int $memberId): array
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
            $sub = $this->rewardNetworkTotals($db, (int) $child['id']);
            $purchase += $sub['purchase'];
            $bv += $sub['bv'];
        }

        return ['purchase' => $purchase, 'bv' => $bv];
    }

    public function exportKmeans()
    {
        $db = db_connect();
        $run = $db->table('kmeans_runs')->orderBy('id', 'DESC')->get()->getRowArray();
        if (! $run) {
            return redirect()->to('/admin/dashboard')->with('error', 'Belum ada hasil K-Means untuk diekspor.');
        }
        $rows = $db->table('member_clusters mc')
            ->select('u.name, u.email, t.name AS tier_name, mc.total_purchase, mc.order_frequency, mc.active_downlines')
            ->join('users u', 'u.id = mc.user_id')
            ->join('cluster_tiers t', 't.id = mc.tier_id')
            ->where('mc.run_id', (int) $run['id'])->orderBy('mc.tier_id')->get()->getResultArray();
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Nama', 'Email', 'Klaster', 'Total Pembelian', 'Frekuensi Order', 'Downline Aktif']);
        foreach ($rows as $row) {
            fputcsv($handle, array_values($row));
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="herbalia-kmeans-' . Time::now()->toDateString() . '.csv"')
            ->setBody("\xEF\xBB\xBF" . $csv);
    }
}

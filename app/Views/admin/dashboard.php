<?= view('layouts/header', ['title' => 'Admin Dashboard — Herbalia Elite']) ?>
<?php
$colors = ['#a8a29e', '#d6d3d1', '#fbbf24', '#34d399', '#7dd3fc'];
$totalMembers = max(1, (int) $memberCount);
$chartDatasets = [];
foreach ($clusterNames as $tier) {
    $number = (int) $tier['cluster_number'];
    $chartDatasets[] = [
        'label' => $tier['name'],
        'data' => array_values(array_map(static function (array $point): array {
            return ['x' => (float) $point['total_purchase'], 'y' => (int) $point['active_downlines']];
        }, array_filter($chartPoints, fn (array $point): bool => (int) $point['cluster_number'] === $number))),
        'backgroundColor' => $colors[$number - 1],
        'pointRadius' => 4,
    ];
}
?>
<main class="mx-auto max-w-7xl space-y-7 px-5 py-8">
    <div class="flex flex-wrap items-end justify-between gap-5">
        <div>
            <span class="text-[10px] font-semibold uppercase tracking-[.25em] text-amber-300">Administrator Workspace</span>
            <h1 class="mt-2 font-display text-2xl font-semibold">Dashboard & Data Mining</h1>
            <p class="mt-2 max-w-2xl text-sm text-stone-400">Evaluasi segmentasi member, pola pembelian, dan verifikasi reward Herbal Elite.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="post" action="<?= site_url('admin/fpgrowth/run') ?>"><?= csrf_field() ?><button class="rounded-xl border border-[#39342d] bg-[#211e19] px-4 py-3 text-sm font-semibold text-stone-200 hover:border-sky-300"><span class="material-symbols-outlined mr-1 text-sky-300">account_tree</span>Generate FP-Growth</button></form>
            <form method="post" action="<?= site_url('admin/kmeans/run') ?>"><?= csrf_field() ?><button class="rounded-xl bg-amber-400 px-4 py-3 text-sm font-bold text-stone-950 hover:bg-amber-300"><span class="material-symbols-outlined mr-1">hub</span>Jalankan K-Means (K=5)</button></form>
        </div>
    </div>

    <?php if ($result = session()->getFlashdata('mining_result')): ?>
        <div class="panel rounded-xl border-emerald-900 bg-emerald-950/30 p-4 text-sm text-emerald-200">
            <?php if (isset($result['silhouette_score'])): ?>
                K-Means selesai: <?= esc((string) ($result['member_count'] ?? 0)) ?> member · Silhouette Score <?= esc((string) $result['silhouette_score']) ?> · Run #<?= esc((string) $result['run_id']) ?>
            <?php else: ?>
                FP-Growth selesai: <?= esc((string) ($result['rule_count'] ?? 0)) ?> aturan ditemukan dari <?= esc((string) ($result['transaction_count'] ?? 0)) ?> transaksi.
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?php foreach ([
            ['Total Member & Transaksi', number_format($memberCount) . ' member', number_format($transactionCount) . ' transaksi paid', 'groups', 'text-amber-300'],
            ['Silhouette Score', $latestRun ? number_format((float) $latestRun['silhouette_score'], 3) : '—', $latestRun ? 'K-Means · K=5' : 'Belum ada hasil clustering', 'scatter_plot', 'text-sky-300'],
            ['Rules FP-Growth', number_format($ruleCount), 'Aturan asosiasi aktif', 'account_tree', 'text-emerald-300'],
            ['Antrean Reward', number_format($pendingCount), 'Termasuk klaim hadiah Villa', 'pending_actions', 'text-orange-300'],
        ] as [$label, $value, $sub, $icon, $color]): ?>
            <article class="panel rounded-2xl p-5">
                <div class="flex items-center justify-between"><span class="text-xs text-stone-400"><?= esc($label) ?></span><span class="material-symbols-outlined <?= esc($color) ?>"><?= esc($icon) ?></span></div>
                <p class="mt-4 font-display text-2xl font-semibold"><?= esc($value) ?></p><p class="mt-1 text-xs text-stone-500"><?= esc($sub) ?></p>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="grid gap-5 lg:grid-cols-12">
        <article class="panel rounded-2xl p-5 lg:col-span-7">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div><h2 class="font-display text-base font-semibold">Visualisasi Klaster K-Means</h2><p class="mt-1 text-xs text-stone-500">X: total pembelian · Y: downline aktif</p></div>
                <a class="text-xs text-amber-300 hover:underline" href="<?= site_url('admin/report/kmeans.csv') ?>">Ekspor CSV ↗</a>
            </div>
            <div class="h-72"><canvas id="cluster-chart" aria-label="Scatter plot klaster member"></canvas></div>
            <?php if (! $chartPoints): ?><p class="mt-2 text-center text-xs text-stone-500">Jalankan K-Means untuk mengisi visualisasi data.</p><?php endif; ?>
        </article>
        <article class="panel rounded-2xl p-5 lg:col-span-5">
            <h2 class="font-display text-base font-semibold">Distribusi 5 Klaster Member</h2>
            <p class="mt-1 text-xs text-stone-500">Jumlah anggota berdasarkan hasil clustering terakhir</p>
            <div class="mt-6 space-y-5">
                <?php foreach ($clusterNames as $tier): $number = (int) $tier['cluster_number']; $count = (int) ($distribution[$number] ?? 0); $percent = min(100, round($count / $totalMembers * 100)); ?>
                    <div>
                        <div class="mb-2 flex justify-between text-xs"><span class="text-stone-300"><?= esc($number . '. ' . $tier['name']) ?></span><span class="font-mono text-stone-500"><?= number_format($count) ?> · <?= esc((string) $percent) ?>%</span></div>
                        <div class="h-2 overflow-hidden rounded-full bg-[#2b2722]"><div class="h-full rounded-full" style="width: <?= esc((string) $percent, 'attr') ?>%;background-color: <?= esc($colors[$number - 1], 'attr') ?>"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($latestRun): ?><p class="mt-6 border-t border-[#2b2722] pt-4 text-xs text-stone-500">Terakhir dijalankan: <?= esc(\CodeIgniter\I18n\Time::parse($latestRun['run_at'], 'UTC')->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s')) ?> WIB> · <?= number_format((int) $latestRun['member_count']) ?> member</p><?php endif; ?>
        </article>
    </section>

    <section id="fpgrowth-panel" class="space-y-3">
        <div><h2 class="font-display text-lg font-semibold">Aturan Asosiasi FP-Growth</h2><p class="mt-1 text-xs text-stone-500">Pola pembelian satu produk → satu produk, confidence dan lift diurutkan tertinggi.</p></div>
        <div class="panel overflow-x-auto rounded-2xl">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-[#2b2722] bg-[#211e19] text-xs text-stone-400"><tr>
                    <th class="px-5 py-3">Pola Pembelian</th><th class="px-5 py-3">Support</th><th class="px-5 py-3">Confidence</th><th class="px-5 py-3">Lift Ratio</th><th class="px-5 py-3 text-right">Aksi Sistem</th>
                </tr></thead>
                <tbody class="divide-y divide-[#2b2722]">
                <?php foreach ($rules as $rule): ?>
                    <tr class="hover:bg-white/[.02]">
                        <td class="px-5 py-4 text-stone-200"><?= esc($rule['antecedent_name']) ?> <span class="text-amber-300">→</span> <?= esc($rule['consequent_name']) ?></td>
                        <td class="px-5 py-4 font-mono text-stone-400"><?= esc(number_format((float) $rule['support'] * 100, 1)) ?>%</td>
                        <td class="px-5 py-4 font-mono text-amber-300"><?= esc(number_format((float) $rule['confidence'] * 100, 1)) ?>%</td>
                        <td class="px-5 py-4 font-mono text-stone-300"><?= esc(number_format((float) $rule['lift_ratio'], 2)) ?></td>
                        <td class="px-5 py-4 text-right"><span class="rounded-full bg-emerald-400/10 px-3 py-1 text-[11px] text-emerald-300"><?= esc($rule['action_label']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (! $rules): ?><tr><td class="px-5 py-8 text-center text-sm text-stone-500" colspan="5">Belum ada aturan. Jalankan FP-Growth setelah transaksi tersedia.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="persetujuan-reward" class="space-y-3">
        <div><h2 class="font-display text-lg font-semibold">Persetujuan Reward</h2><p class="mt-1 text-xs text-stone-500">Verifikasi pencairan dan catat penyerahan hadiah tingkat lanjut.</p></div>
        <div class="panel overflow-x-auto rounded-2xl">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="border-b border-[#2b2722] bg-[#211e19] text-xs text-stone-400"><tr><th class="px-5 py-3">Penerima</th><th class="px-5 py-3">Klaster</th><th class="px-5 py-3">Reward</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi Admin</th></tr></thead>
                <tbody class="divide-y divide-[#2b2722]">
                <?php foreach ($claims as $claim): ?>
                    <tr>
                        <td class="px-5 py-4"><span class="block text-stone-200"><?= esc($claim['member_name']) ?></span><span class="text-xs text-stone-600"><?= esc($claim['email']) ?></span></td>
                        <td class="px-5 py-4 text-stone-400"><?= esc($claim['tier_name']) ?></td><td class="px-5 py-4 text-stone-300"><?= esc($claim['reward_description']) ?></td>
                        <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-[11px] <?= $claim['status'] === 'pending' ? 'bg-amber-400/10 text-amber-300' : ($claim['status'] === 'approved' ? 'bg-emerald-400/10 text-emerald-300' : 'bg-stone-700/40 text-stone-300') ?>"><?= esc(ucfirst($claim['status'])) ?></span></td>
                        <td class="px-5 py-4">
                            <div class="flex justify-end gap-2">
                                <?php if ($claim['status'] === 'pending'): ?>
                                    <form method="post" action="<?= site_url('admin/rewards/' . $claim['id'] . '/approve') ?>"><?= csrf_field() ?><button class="rounded-lg bg-amber-400 px-3 py-2 text-xs font-semibold text-stone-950"><?= (int) $claim['cluster_number'] === 5 ? 'Setujui' : 'Setujui Pencairan' ?></button></form>
                                    <form method="post" action="<?= site_url('admin/rewards/' . $claim['id'] . '/reject') ?>"><?= csrf_field() ?><button class="rounded-lg border border-[#39342d] px-3 py-2 text-xs text-stone-300">Tolak</button></form>
                                <?php elseif ($claim['status'] === 'approved' && (int) $claim['cluster_number'] === 5): ?>
                                    <form method="post" action="<?= site_url('admin/rewards/' . $claim['id'] . '/deliver') ?>"><?= csrf_field() ?><button class="rounded-lg bg-sky-400 px-3 py-2 text-xs font-semibold text-sky-950">Catat Penyerahan Villa</button></form>
                                <?php else: ?><span class="text-xs text-stone-600">Selesai</span><?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (! $claims): ?><tr><td class="px-5 py-8 text-center text-sm text-stone-500" colspan="5">Belum ada klaim reward.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const clusterData = <?= json_encode($chartDatasets, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const chartElement = document.getElementById('cluster-chart');
if (chartElement) new Chart(chartElement, {
    type: 'scatter',
    data: { datasets: clusterData },
    options: { maintainAspectRatio: false, plugins: { legend: { labels: { color: '#c4bcb0', usePointStyle: true } } },
        scales: {
            x: { title: { display: true, text: 'Total Pembelian (Rp)', color: '#a8a29e' }, ticks: { color: '#78716c' }, grid: { color: '#2b2722' } },
            y: { title: { display: true, text: 'Downline Aktif', color: '#a8a29e' }, ticks: { color: '#78716c' }, grid: { color: '#2b2722' }, beginAtZero: true }
        } }
});
</script>
<?= view('layouts/footer') ?>

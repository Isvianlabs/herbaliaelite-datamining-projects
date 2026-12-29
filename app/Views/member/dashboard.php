<?= view('layouts/header', ['title' => 'Member Portal — Herbalia Elite']) ?>
<?php
$currentCluster = (int) $user['cluster_number'];
$progress = min(100, (int) round($currentCluster / 5 * 100));
$initials = implode('', array_map(static fn (string $part): string => strtoupper(substr($part, 0, 1)), array_slice(explode(' ', trim($user['name'])), 0, 2)));
?>
<main class="mx-auto max-w-7xl space-y-10 px-5 py-8">
    <?php $minimum = (new \Config\RewardRules())->activationPurchase; $remaining = $minimum - (float) $user['total_purchase']; ?>
    <?php if ($remaining > 0): ?>
        <div class="rounded-2xl border border-amber-300/40 bg-amber-400/10 p-4 text-sm text-amber-200">Belanja Rp <?= number_format($remaining, 0, ',', '.') ?> lagi untuk menjadi member aktif.</div>
    <?php endif; ?>
    <section class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><span class="text-[10px] font-semibold uppercase tracking-[.25em] text-amber-300">My Rewards & Milestones</span><h1 class="mt-2 font-display text-2xl font-semibold">Progres Klaster K-Means Anda</h1></div>
            <div class="rounded-xl border border-[#2b2722] bg-[#181613] px-4 py-3 text-xs text-stone-400">Downline Aktif <strong class="ml-1 font-mono text-stone-100"><?= number_format((int) $user['active_downlines']) ?></strong></div>
        </div>
        <div class="grid gap-5 lg:grid-cols-12">
            <article class="panel flex flex-col justify-between gap-6 rounded-2xl p-6 sm:p-8 lg:col-span-8">
                <div>
                    <div class="flex flex-wrap items-center gap-2"><span class="rounded-full bg-amber-400/10 px-3 py-1 text-[11px] font-semibold text-amber-300">Hasil K-Means · Level <?= esc((string) $currentCluster) ?></span><span class="text-xs text-stone-500"><?= esc($tier['name'] ?? 'Passive Member') ?></span></div>
                    <h2 class="mt-4 font-display text-xl font-semibold"><?= esc($tier['reward_description'] ?? 'Voucher Diskon 10%') ?></h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-stone-400">Status level Anda dihitung dari transaksi dan pertumbuhan jaringan. Ajukan milestone yang telah terbuka untuk ditinjau admin.</p>
                </div>
                <div>
                    <div class="mb-2 flex justify-between text-xs"><span class="text-stone-400">Progres menuju Grand Reward Villa</span><span class="font-mono text-amber-300"><?= esc((string) $progress) ?>%</span></div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-[#2b2722]"><div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-amber-200" style="width: <?= esc((string) $progress, 'attr') ?>%"></div></div>
                    <div class="mt-3 flex justify-between text-[10px] text-stone-600"><span><?= esc($tier['name'] ?? 'Passive Member') ?></span><span>Crown Director · 1 Unit Villa</span></div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <?php foreach ([
                        ['Total Belanja', 'Rp ' . number_format((float) $user['total_purchase'], 0, ',', '.'), 'payments'],
                        ['Downline Aktif', number_format((int) $user['active_downlines']), 'groups'],
                        ['Poin BV', number_format((float) $user['bv_points'], 0), 'stars'],
                    ] as [$label, $value, $icon]): ?>
                        <div class="rounded-xl border border-[#2b2722] bg-[#100f0d] p-4"><span class="material-symbols-outlined text-amber-300"><?= esc($icon) ?></span><p class="mt-3 text-xs text-stone-500"><?= esc($label) ?></p><p class="mt-1 font-display text-lg font-semibold"><?= esc($value) ?></p></div>
                    <?php endforeach; ?>
                </div>
            </article>
            <aside class="relative flex min-h-64 flex-col justify-end overflow-hidden rounded-2xl border border-[#3b3426] bg-[#13110e] p-6 lg:col-span-4">
                <img src="<?= esc(base_url('images/villa.jpeg'), 'attr') ?>" alt="Grand Reward 1 Unit Villa" class="absolute inset-0 h-full w-full object-cover opacity-55">
                <div class="absolute inset-0 bg-gradient-to-t from-[#13110e] via-[#13110e]/45 to-transparent"></div>
                <div class="relative">
                    <span class="mb-2 w-fit rounded-full border border-amber-300/30 px-3 py-1 text-[10px] uppercase tracking-widest text-amber-200">Super Tier · Klaster 5</span>
                    <h2 class="font-display text-xl font-semibold">Grand Reward: 1 Unit Villa</h2>
                    <p class="mt-2 text-xs leading-5 text-stone-300">Perjalanan menuju hadiah puncak terbuka melalui pertumbuhan bisnis berkelanjutan.</p>
                    <div class="mt-4 border-t border-white/10 pt-3 text-xs text-stone-400">Status Anda <span class="float-right text-amber-200"><?= esc((string) max(0, 5 - $currentCluster)) ?> level lagi</span></div>
                </div>
            </aside>
        </div>
        <section class="panel rounded-2xl p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <span class="text-[10px] font-semibold uppercase tracking-[.18em] text-amber-300">Kelayakan Grand Reward Villa</span>
                    <h2 class="mt-2 font-display text-base font-semibold"><?= $rewardEligibility['eligible'] ? 'Semua syarat telah terpenuhi' : 'Syarat kelayakan belum lengkap' ?></h2>
                </div>
                <span class="rounded-full border <?= $rewardEligibility['eligible'] ? 'border-emerald-800 bg-emerald-950/40 text-emerald-300' : 'border-amber-900 bg-amber-950/30 text-amber-300' ?> px-3 py-1 text-xs"><?= esc((string) $rewardEligibility['progress']) ?>% · <?= esc((string) $rewardEligibility['passedCount']) ?>/<?= esc((string) $rewardEligibility['totalCount']) ?> syarat</span>
            </div>
            <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($rewardEligibility['checks'] as $check): ?>
                    <div class="rounded-xl border <?= $check['passed'] ? 'border-emerald-900/70 bg-emerald-950/20' : 'border-[#2b2722] bg-[#100f0d]' ?> p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-stone-400"><?= esc($check['label']) ?></span>
                            <span class="material-symbols-outlined text-base <?= $check['passed'] ? 'text-emerald-300' : 'text-stone-600' ?>"><?= $check['passed'] ? 'check_circle' : 'radio_button_unchecked' ?></span>
                        </div>
                        <?php
                            $valueLabel = (float) $check['value'];
                            if (in_array($check['label'], ['Pembelian Pribadi', 'Omzet Jaringan', 'Dana Cadangan Villa'], true)) {
                                $valueText = 'Rp ' . number_format($valueLabel, 0, ',', '.');
                                $targetText = 'Rp ' . number_format((float) $check['target'], 0, ',', '.');
                            } elseif ($check['label'] === 'BV Jaringan') {
                                $valueText = number_format($valueLabel, 0) . ' BV';
                                $targetText = number_format((float) $check['target'], 0) . ' BV';
                            } elseif ($check['label'] === 'Masa Aktif') {
                                $valueText = (int) $valueLabel . ' bulan';
                                $targetText = (int) $check['target'] . ' bulan';
                            } elseif ($check['label'] === 'Klaster 5 Crown Director') {
                                $valueText = 'K' . (int) $valueLabel;
                                $targetText = 'K5';
                            } else {
                                $valueText = (int) $valueLabel . ' orang';
                                $targetText = (int) $check['target'] . ' orang';
                            }
                        ?>
                        <p class="mt-2 font-mono text-xs <?= $check['passed'] ? 'text-emerald-300' : 'text-stone-300' ?>"><?= esc($valueText) ?></p>
                        <p class="mt-1 text-[10px] text-stone-600">Target: <?= esc($targetText) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <?php foreach ($tiers as $item): $number = (int) $item['cluster_number']; $claim = $claims[$number] ?? null; $unlocked = $number <= $currentCluster; ?>
                <article class="flex min-h-48 flex-col justify-between rounded-xl border p-4 <?= $number === $currentCluster ? 'border-amber-400 bg-[#211e19]' : 'border-[#2b2722] bg-[#181613]' ?>">
                    <div class="flex items-center justify-between"><span class="text-[10px] font-mono uppercase tracking-widest <?= $unlocked ? 'text-amber-300' : 'text-stone-600' ?>">Klaster <?= esc((string) $number) ?></span><span class="material-symbols-outlined <?= $unlocked ? 'text-amber-300' : 'text-stone-700' ?>"><?= $unlocked ? 'workspace_premium' : 'lock' ?></span></div>
                    <div><h3 class="mt-4 font-display text-sm font-semibold"><?= esc($item['name']) ?></h3><p class="mt-1 min-h-10 text-xs leading-5 text-stone-500"><?= esc($item['reward_description']) ?></p></div>
                    <div class="mt-3 border-t border-[#2b2722] pt-3">
                        <?php if ($claim && in_array($claim['status'], ['pending', 'approved', 'delivered'], true)): ?>
                            <span class="text-[11px] <?= $claim['status'] === 'pending' ? 'text-amber-300' : 'text-emerald-300' ?>"><?= $claim['status'] === 'pending' ? 'Menunggu Admin' : ($claim['status'] === 'delivered' ? 'Diserahkan' : 'Disetujui') ?></span>
                        <?php elseif (! $unlocked): ?><span class="text-[11px] text-stone-600">Terkunci</span>
                        <?php else: ?>
                            <?php if ($claim && $claim['status'] === 'rejected'): ?><span class="mb-2 block text-[10px] text-red-300">Klaim sebelumnya ditolak</span><?php endif; ?>
                            <?php if ($number === 5 && ! $rewardEligibility['eligible']): ?>
                                <span class="text-[11px] text-stone-600">Belum memenuhi syarat Villa</span>
                            <?php else: ?>
                                <form method="post" action="<?= site_url('member/rewards/claim/' . $number) ?>"><?= csrf_field() ?><button class="w-full rounded-lg bg-amber-400 px-3 py-2 text-xs font-bold text-stone-950 hover:bg-amber-300">Klaim Reward</button></form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($recommendations): $recommendation = $recommendations[0]; ?>
        <section class="rounded-2xl border border-sky-900/60 bg-gradient-to-r from-sky-950/30 to-[#181613] p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-start gap-4"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-400/10 text-sky-300"><span class="material-symbols-outlined">auto_awesome</span></span>
                    <div><span class="text-[10px] font-semibold uppercase tracking-widest text-sky-300">Rekomendasi Paket Produk · FP-Growth</span><h2 class="mt-1 font-display text-base font-semibold"><?= esc($recommendation['antecedent_name']) ?> + <?= esc($recommendation['consequent_name']) ?></h2><p class="mt-1 text-xs text-stone-400">Pola belanja teratas untuk Anda. Confidence <?= esc(number_format((float) $recommendation['confidence'] * 100, 1)) ?>% · Lift <?= esc(number_format((float) $recommendation['lift_ratio'], 2)) ?>×</p></div>
                </div>
                <form method="post" action="<?= site_url('member/cart/bundle') ?>" class="flex flex-wrap gap-2"><?= csrf_field() ?><input type="hidden" name="products[]" value="<?= esc((string) $recommendation['antecedent_product_id'], 'attr') ?>"><input type="hidden" name="products[]" value="<?= esc((string) $recommendation['consequent_product_id'], 'attr') ?>"><button class="rounded-xl bg-sky-300 px-4 py-3 text-xs font-bold text-sky-950 hover:bg-sky-200">+ Tambah Paket Sekaligus</button></form>
            </div>
        </section>
    <?php endif; ?>

    <section id="store-section" class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4"><div><span class="text-[10px] font-semibold uppercase tracking-[.25em] text-sky-300">Member Store</span><h2 class="mt-2 font-display text-2xl font-semibold">Katalog Suplemen & Nutrisi</h2></div><a href="<?= site_url('member/store') ?>" class="text-sm text-amber-300 hover:underline">Lihat semua produk →</a></div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach (array_slice($products, 0, 4) as $product): ?>
                <article class="panel overflow-hidden rounded-xl">
                    <a href="<?= site_url('member/product/' . $product['slug']) ?>" class="block h-32 overflow-hidden bg-[#100f0d]"><img src="<?= esc(base_url('images/products/' . (int) $product['id'] . '.jpeg'), 'attr') ?>" alt="<?= esc($product['name']) ?>" class="h-full w-full object-cover transition duration-300 hover:scale-105"></a>
                    <div class="p-4"><span class="text-[10px] text-amber-300">+<?= esc(number_format((float) $product['bv_points'], 0)) ?> Poin BV</span><a href="<?= site_url('member/product/' . $product['slug']) ?>"><h3 class="mt-1 min-h-10 font-display text-sm font-semibold"><?= esc($product['name']) ?></h3></a><p class="mt-2 font-mono text-sm">Rp <?= esc(number_format((float) $product['price'], 0, ',', '.')) ?></p>
                        <form class="mt-3" method="post" action="<?= site_url('member/cart/add/' . $product['id']) ?>"><?= csrf_field() ?><button class="w-full rounded-lg border border-[#39342d] px-3 py-2 text-xs text-stone-200 hover:border-amber-300 hover:text-amber-300">Tambah ke Keranjang</button></form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?= view('layouts/footer') ?>

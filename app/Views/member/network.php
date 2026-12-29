<?= view('layouts/header', ['title' => 'Jaringan Downline — Herbalia Elite']) ?>
<main id="top" class="mx-auto flex w-full max-w-7xl flex-col gap-6 px-5 pt-8">
    <section class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <span class="font-mono text-xs uppercase tracking-[.18em] text-amber-300">Member Network</span>
            <h1 class="mt-1 font-display text-2xl font-semibold text-stone-100 md:text-[28px]">Jaringan Downline</h1>
            <p class="mt-1 text-sm text-stone-500">Visualisasi hierarki pohon member yang terhubung ke sponsor Anda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 rounded-lg border border-[#2b2722] bg-[#181613] px-3 py-2 text-xs">
            <span class="text-stone-500">Klaster:</span>
            <span class="rounded-full bg-sky-400 px-2 py-1 text-[11px] font-semibold text-sky-950">Klaster 5</span>
            <span class="rounded-full bg-emerald-900 px-2 py-1 text-[11px] font-semibold text-emerald-200">Klaster 4</span>
            <span class="rounded-full bg-amber-900 px-2 py-1 text-[11px] font-semibold text-amber-100">Klaster 3</span>
            <span class="rounded-full bg-[#363432] px-2 py-1 text-[11px] text-stone-300">Klaster 1</span>
            <span class="mx-1 h-4 w-px bg-[#2b2722]" aria-hidden="true"></span>
            <span class="inline-flex items-center gap-1 text-sky-300"><span class="material-symbols-outlined text-[16px]">man</span><span class="text-stone-400">Laki-laki</span></span>
            <span class="inline-flex items-center gap-1 text-amber-300"><span class="material-symbols-outlined text-[16px]">woman</span><span class="text-stone-400">Perempuan</span></span>
        </div>
    </section>

    <section class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-[#2b2722] bg-[#181613] px-5 py-5 md:px-8">
        <div>
            <span class="text-xs text-stone-500">Sponsor / Upline</span>
            <p class="mt-1 font-display text-lg font-semibold text-stone-100"><?= esc($root['name']) ?></p>
        </div>
        <div class="flex items-center gap-8">
            <div class="text-right">
                <span class="block text-xs text-stone-500">Total Omzet Jaringan</span>
                <span class="font-mono text-sm text-stone-100">Rp <?= esc(number_format($networkPurchase, 0, ',', '.')) ?></span>
            </div>
            <div class="text-right">
                <span class="block text-xs text-stone-500">Downline tercatat</span>
                <span class="font-display text-2xl font-semibold text-amber-300"><?= esc((string) $networkCount) ?></span>
            </div>
        </div>
    </section>

    <section aria-label="Pohon Jaringan Downline" class="overflow-x-auto rounded-lg border border-[#2b2722] bg-[#0f0e0c] p-5 md:p-8">
        <div class="min-w-[840px] flex flex-col items-center">
            <button type="button"
                data-name="<?= esc($root['name']) ?>"
                data-email="<?= esc($root['email']) ?>"
                data-cluster="<?= esc('Klaster ' . $root['cluster_number'] . ' (' . $root['tier_name'] . ')') ?>"
                data-spend="<?= esc('Rp ' . number_format((float) $root['total_purchase'], 0, ',', '.')) ?>"
                data-orders="<?= esc((string) $root['order_frequency'] . ' Order') ?>"
                data-upline="Root Upline"
                data-gender="<?= ((int) $root['id'] % 2 === 0) ? 'P' : 'L' ?>"
                class="network-node w-72 rounded-lg border-2 border-amber-300 bg-[#211f1d] p-4 text-left transition hover:bg-[#363432]">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-300 text-amber-950">
                            <span class="material-symbols-outlined text-[20px]"><?= ((int) $root['id'] % 2 === 0) ? 'woman' : 'man' ?></span>
                        </div>
                        <div>
                            <p class="font-display text-base font-semibold leading-tight text-stone-100"><?= esc($root['name']) ?></p>
                            <p class="text-xs text-stone-500">Sponsor Utama</p>
                        </div>
                    </div>
                    <span class="rounded-full border border-amber-300/40 bg-amber-300/10 px-2 py-0.5 font-mono text-xs text-amber-300">Root</span>
                </div>
                <div class="mt-3 flex items-center justify-between border-t border-[#2b2722] pt-2 text-xs text-stone-400">
                    <span><?= esc(count($branches)) ?> Direct • <?= esc((string) $networkCount) ?> Total</span>
                    <span class="font-mono text-amber-300">K<?= esc((string) $root['cluster_number']) ?></span>
                </div>
            </button>
            <div class="h-8 w-px bg-[#3d3833]"></div>

            <?php if ($branches): ?>
                <?php
                $renderDescendantTree = null;
                $renderDescendantTree = function (array $members, int $depth = 1) use (&$renderDescendantTree): void {
                    foreach ($members as $member) {
                        $cluster = (int) $member['cluster_number'];
                        $gender = ((int) $member['id'] % 2 === 0) ? 'P' : 'L';
                        $panelId = 'tree-children-' . (int) $member['id'];
                        ?>
                        <div class="mt-2 border-l border-[#3d3833] pl-3">
                            <button type="button"
                                data-name="<?= esc($member['name']) ?>"
                                data-email="<?= esc($member['email']) ?>"
                                data-cluster="<?= esc('Klaster ' . $cluster . ' (' . $member['tier_name'] . ')') ?>"
                                data-spend="<?= esc('Rp ' . number_format((float) $member['total_purchase'], 0, ',', '.')) ?>"
                                data-orders="<?= esc((string) $member['order_frequency'] . ' Order') ?>"
                                data-upline="<?= esc($member['upline_name']) ?>"
                                data-gender="<?= $gender ?>"
                                class="network-node flex w-full items-center gap-2 rounded border border-[#2b2722] bg-[#211f1d] p-2 text-left hover:border-amber-300">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= $gender === 'P' ? 'border border-amber-300/40 bg-amber-300/15 text-amber-300' : 'border border-sky-400/40 bg-sky-400/15 text-sky-300' ?>">
                                    <span class="material-symbols-outlined text-[16px]"><?= $gender === 'P' ? 'woman' : 'man' ?></span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-xs font-semibold text-stone-100"><?= esc($member['name']) ?></span>
                                    <span class="block truncate font-mono text-[10px] text-stone-500">Rp <?= esc(number_format((float) $member['total_purchase'], 0, ',', '.')) ?></span>
                                </span>
                                <span class="shrink-0 font-mono text-[11px] <?= $cluster >= 3 ? 'text-amber-300' : 'text-stone-400' ?>">K<?= esc((string) $cluster) ?></span>
                            </button>
                            <?php if ($member['children']): ?>
                                <button type="button"
                                    class="branch-toggle mt-2 flex w-full items-center justify-between rounded border border-dashed border-[#3d3833] px-2 py-1.5 text-[11px] text-stone-400 hover:border-amber-300"
                                    data-target="<?= esc($panelId, 'attr') ?>"
                                    aria-expanded="false">
                                    <span>Lihat <?= esc((string) count($member['children'])) ?> sub-downline</span>
                                    <span class="toggle-icon material-symbols-outlined text-[15px] text-amber-300">expand_more</span>
                                </button>
                                <div id="<?= esc($panelId, 'attr') ?>" class="branch-panel hidden">
                                    <?php $renderDescendantTree($member['children'], $depth + 1); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php
                    }
                };
                ?>
                <div class="relative w-full">
                    <div class="relative h-6">
                        <div class="absolute left-[10%] right-[10%] top-0 h-px bg-[#3d3833]"></div>
                        <?php for ($i = 0; $i < 5; $i++): ?>
                            <div class="absolute top-0 h-6 w-px bg-[#3d3833]" style="left: <?= ((2 * $i + 1) * 10) ?>%"></div>
                        <?php endfor; ?>
                    </div>
                    <div class="grid gap-3 md:grid-cols-5">
                        <?php foreach (array_slice($branches, 0, 5) as $member): ?>
                            <?php
                                $cluster = (int) $member['cluster_number'];
                                $gender = ((int) $member['id'] % 2 === 0) ? 'P' : 'L';
                                $panelId = 'direct-children-' . (int) $member['id'];
                                $clusterClass = match ($cluster) {
                                    5 => 'bg-sky-400 text-sky-950',
                                    4 => 'bg-emerald-900 text-emerald-200',
                                    3 => 'bg-amber-900 text-amber-100',
                                    2 => 'bg-[#2b2722] text-stone-300',
                                    default => 'bg-[#363432] text-stone-300',
                                };
                            ?>
                            <div class="flex flex-col items-center">
                                <button type="button"
                                    data-name="<?= esc($member['name']) ?>"
                                    data-email="<?= esc($member['email']) ?>"
                                    data-cluster="<?= esc('Klaster ' . $cluster . ' (' . $member['tier_name'] . ')') ?>"
                                    data-spend="<?= esc('Rp ' . number_format((float) $member['total_purchase'], 0, ',', '.')) ?>"
                                    data-orders="<?= esc((string) $member['order_frequency'] . ' Order') ?>"
                                    data-upline="<?= esc($root['name']) ?>"
                                    data-gender="<?= $gender ?>"
                                    class="network-node w-full rounded-md border border-[#3d3833] bg-[#1d1b19] p-3 text-left transition hover:border-amber-300">
                                    <div class="mb-2 flex items-center justify-between gap-2">
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold <?= $clusterClass ?>">Klaster <?= esc((string) $cluster) ?></span>
                                        <span class="font-mono text-[11px] text-stone-500"><?= esc((string) $member['order_frequency']) ?> order</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border <?= $gender === 'P' ? 'border-amber-300/40 bg-amber-300/15 text-amber-300' : 'border-sky-400/40 bg-sky-400/15 text-sky-300' ?>">
                                            <span class="material-symbols-outlined text-[18px]"><?= $gender === 'P' ? 'woman' : 'man' ?></span>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate font-display text-sm font-semibold text-stone-100"><?= esc($member['name']) ?></p>
                                            <p class="truncate text-xs text-stone-500"><?= esc($member['email']) ?></p>
                                        </div>
                                    </div>
                                    <p class="mt-3 font-mono text-sm text-amber-300">Rp <?= esc(number_format((float) $member['total_purchase'], 0, ',', '.')) ?></p>
                                </button>
                                <div class="h-6 w-px bg-[#3d3833]"></div>
                                <?php if ($member['children']): ?>
                                    <button type="button"
                                        class="branch-toggle w-full rounded border border-dashed border-[#3d3833] px-2 py-2 text-[11px] text-stone-400 hover:border-amber-300"
                                        data-target="<?= esc($panelId, 'attr') ?>"
                                        aria-expanded="false">
                                        <span>Lihat <?= esc((string) count($member['children'])) ?> sub-downline</span>
                                    </button>
                                    <div id="<?= esc($panelId, 'attr') ?>" class="branch-panel hidden w-full">
                                        <?php $renderDescendantTree($member['children']); ?>
                                    </div>
                                <?php else: ?>
                                    <div class="w-full rounded border border-dashed border-[#3d3833] px-2 py-2 text-center text-[11px] text-stone-500">Belum ada sub-downline</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="mt-2 rounded-lg border border-dashed border-[#3d3833] px-8 py-6 text-center">
                    <p class="text-sm text-stone-400">Belum ada downline langsung.</p>
                    <p class="mt-1 text-xs text-stone-600">Member baru yang menggunakan sponsor Anda akan tampil di sini.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section aria-label="Detail Member Terpilih" class="flex flex-wrap items-center justify-between gap-6 rounded-lg border border-[#2b2722] bg-[#211f1d] p-5 md:p-6">
        <div class="flex items-center gap-4">
            <div id="detail-avatar" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-sky-400/40 bg-sky-400/15 text-sky-300">
                <span id="detail-icon" class="material-symbols-outlined text-[20px]">man</span>
            </div>
            <div>
                <span class="font-mono text-xs uppercase text-sky-300">Detail Node Terpilih</span>
                <p id="detail-name" class="mt-1 font-display text-lg font-semibold text-stone-100"><?= esc(count($branches) ? $branches[0]['name'] : $root['name']) ?></p>
                <p id="detail-email" class="text-xs text-stone-500"><?= esc(count($branches) ? $branches[0]['email'] . ' • Upline: ' . $root['name'] : $root['email']) ?></p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-8">
            <div>
                <span class="block text-xs text-stone-500">Klaster K-Means</span>
                <span id="detail-cluster" class="text-sm font-semibold text-stone-100"><?= esc(count($branches) ? 'Klaster ' . $branches[0]['cluster_number'] . ' (' . $branches[0]['tier_name'] . ')' : 'Klaster ' . $root['cluster_number']) ?></span>
            </div>
            <div>
                <span class="block text-xs text-stone-500">Total Belanja</span>
                <span id="detail-spend" class="font-mono text-sm text-amber-300">Rp <?= esc(count($branches) ? number_format((float) $branches[0]['total_purchase'], 0, ',', '.') : number_format((float) $root['total_purchase'], 0, ',', '.')) ?></span>
            </div>
            <div>
                <span class="block text-xs text-stone-500">Frekuensi Order</span>
                <span id="detail-orders" class="font-mono text-sm text-stone-100"><?= esc(count($branches) ? (string) $branches[0]['order_frequency'] . ' Order' : (string) $root['order_frequency'] . ' Order') ?></span>
            </div>
        </div>
    </section>
    <section class="panel w-full overflow-x-auto rounded-2xl p-5 md:p-6">
        <h2 class="font-display font-semibold">Bonus Direct</h2>
        <?php foreach ($bonuses as $bonus): ?>
            <div class="mt-3 flex justify-between gap-3 text-sm">
                <span><?= esc($bonus['referred_name']) ?></span>
                <span class="font-mono">Rp <?= esc(number_format((float) $bonus['amount'], 0, ',', '.')) ?> · <?= esc(['pending' => 'Menunggu', 'paid' => 'Dibayar', 'rejected' => 'Ditolak'][$bonus['status']]) ?></span>
            </div>
        <?php endforeach; ?>
        <?php if (! $bonuses): ?>
            <p class="mt-3 text-sm text-stone-500">Belum ada bonus. Bonus muncul setelah direct baru melakukan pembelian pertama.</p>
        <?php endif; ?>
    </section>
</main>

<script>
document.querySelectorAll('.branch-toggle').forEach(function (toggle) {
    toggle.addEventListener('click', function () {
        const panel = document.getElementById(this.dataset.target);
        const isOpen = !panel.classList.contains('hidden');
        panel.classList.toggle('hidden');
        this.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        const icon = this.querySelector('.toggle-icon');
        if (icon) {
            icon.textContent = isOpen ? 'expand_more' : 'expand_less';
        }
    });
});

document.querySelectorAll('.network-node').forEach(function (node) {
    node.addEventListener('click', function () {
        document.getElementById('detail-name').textContent = this.dataset.name;
        document.getElementById('detail-email').textContent = this.dataset.email + ' • Upline: ' + this.dataset.upline;
        document.getElementById('detail-cluster').textContent = this.dataset.cluster;
        document.getElementById('detail-spend').textContent = this.dataset.spend;
        document.getElementById('detail-orders').textContent = this.dataset.orders;

        const avatar = document.getElementById('detail-avatar');
        const icon = document.getElementById('detail-icon');
        if (this.dataset.gender === 'P') {
            icon.textContent = 'woman';
            avatar.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-amber-300/40 bg-amber-300/15 text-amber-300';
        } else {
            icon.textContent = 'man';
            avatar.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-sky-400/40 bg-sky-400/15 text-sky-300';
        }
    });
});
</script>

<?= view('layouts/footer') ?>

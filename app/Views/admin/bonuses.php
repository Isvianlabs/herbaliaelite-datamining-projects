<?= view('layouts/header', ['title' => 'Bonus Direct — Herbalia Elite']) ?>
<main class="mx-auto max-w-7xl space-y-6 px-5 py-8">
    <h1 class="font-display text-2xl font-semibold">Bonus Direct</h1>
    <section class="panel overflow-x-auto rounded-2xl">
        <table class="w-full min-w-[800px] text-left text-sm">
            <thead class="border-b border-[#2b2722] bg-[#211e19] text-xs text-stone-400"><tr><th class="px-5 py-3">Sponsor</th><th class="px-5 py-3">Direct baru</th><th class="px-5 py-3">Pembelian pertama</th><th class="px-5 py-3">Bonus</th><th class="px-5 py-3">Status</th></tr></thead>
            <tbody class="divide-y divide-[#2b2722]">
            <?php foreach ($bonuses as $bonus): ?>
                <tr>
                    <td class="px-5 py-3"><?= esc($bonus['sponsor_name']) ?></td>
                    <td class="px-5 py-3"><?= esc($bonus['referred_name']) ?></td>
                    <td class="px-5 py-3 font-mono">Rp <?= esc(number_format((float) $bonus['total_amount'], 0, ',', '.')) ?><span class="block text-xs text-stone-600"><?= esc($bonus['order_number']) ?></span></td>
                    <td class="px-5 py-3 font-mono text-amber-300">Rp <?= esc(number_format((float) $bonus['amount'], 0, ',', '.')) ?></td>
                    <td class="px-5 py-3">
                        <?php if ($bonus['status'] === 'pending'): ?>
                            <?php foreach (['paid' => 'Tandai dibayar', 'reject' => 'Tolak'] as $action => $label): ?>
                                <form class="inline" method="post" action="<?= site_url('admin/bonuses/' . $bonus['id'] . '/' . $action) ?>" onsubmit="return confirm('<?= $label ?>?')"><?= csrf_field() ?><button class="mr-2 rounded-lg border border-[#39342d] px-3 py-1 text-xs hover:border-amber-300"><?= $label ?></button></form>
                            <?php endforeach; ?>
                        <?php else: ?><?= $bonus['status'] === 'paid' ? 'Dibayar' : 'Ditolak' ?><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (! $bonuses): ?><tr><td colspan="5" class="px-5 py-8 text-center text-stone-500">Belum ada bonus.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
    <?= view('layouts/pagination', ['pager' => $pager, 'q' => '', 'url' => 'admin/bonuses']) ?>
</main>
<?= view('layouts/footer') ?>

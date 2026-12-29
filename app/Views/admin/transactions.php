<?= view('layouts/header', ['title' => 'Riwayat Transaksi — Herbalia Elite']) ?>
<main class="mx-auto max-w-7xl space-y-6 px-5 py-8">
    <div><span class="text-[10px] font-semibold uppercase tracking-[.25em] text-amber-300">Order Management</span><h1 class="mt-2 font-display text-2xl font-semibold">Riwayat Transaksi</h1><p class="mt-2 text-sm text-stone-500">Seluruh transaksi jaringan, diurutkan dari yang terbaru.</p></div>
    <form method="get" action="<?= site_url('admin/transactions') ?>" class="flex flex-wrap items-center gap-2">
        <input type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari invoice, nama, atau email" aria-label="Cari invoice, nama, atau email" class="w-full max-w-md rounded-xl border-[#39342d] bg-[#100f0d] text-sm">
        <button class="rounded-xl bg-amber-400 px-5 py-2 text-sm font-bold text-stone-950">Cari</button>
        <label class="flex items-center gap-2 text-sm text-stone-400">Tampilkan
            <select name="per_page" onchange="this.form.submit()" class="rounded-xl border-[#39342d] bg-[#100f0d] text-sm text-stone-100"><?php foreach ([10, 25, 50, 100] as $size): ?><option value="<?= $size ?>" <?= $pager['perPage'] === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select>
            data
        </label>
        <?php if ($q !== ''): ?><a href="<?= site_url('admin/transactions') ?>" class="text-sm text-stone-400 hover:text-amber-300">Reset</a><?php endif; ?>
    </form>
    <section class="panel overflow-x-auto rounded-2xl">
        <table class="w-full min-w-[800px] text-left text-sm">
            <thead class="border-b border-[#2b2722] bg-[#211e19] text-xs text-stone-400"><tr><th class="px-5 py-3">Invoice</th><th class="px-5 py-3">Member</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">BV</th><th class="px-5 py-3">Status</th></tr></thead>
            <tbody class="divide-y divide-[#2b2722]">
                <?php foreach ($transactions as $transaction): ?>
                    <tr><td class="px-5 py-4 font-mono text-amber-300"><?= esc($transaction['invoice_number']) ?></td><td class="px-5 py-4"><span class="block text-stone-200"><?= esc($transaction['member_name']) ?></span><span class="text-xs text-stone-600"><?= esc($transaction['email']) ?></span></td><td class="px-5 py-4 text-stone-400"><?= esc($transaction['created_at']) ?></td><td class="px-5 py-4 font-mono text-stone-200">Rp <?= esc(number_format((float) $transaction['total_amount'], 0, ',', '.')) ?></td><td class="px-5 py-4 text-stone-400"><?= esc(number_format((float) $transaction['bv_earned'], 0)) ?></td><td class="px-5 py-4"><span class="rounded-full bg-emerald-400/10 px-3 py-1 text-xs text-emerald-300"><?= esc(ucfirst($transaction['status'])) ?></span></td></tr>
                <?php endforeach; ?>
                <?php if (! $transactions): ?><tr><td colspan="6" class="px-5 py-8 text-center text-stone-500"><?= $q === '' ? 'Belum ada transaksi.' : 'Transaksi tidak ditemukan.' ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
    <?= view('layouts/pagination', ['pager' => $pager, 'q' => $q, 'url' => 'admin/transactions']) ?>
</main>
<?= view('layouts/footer') ?>

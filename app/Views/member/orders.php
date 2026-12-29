<?= view('layouts/header', ['title' => 'Riwayat Belanja — Herbalia Elite']) ?>
<main class="mx-auto max-w-5xl space-y-6 px-5 py-8">
    <div><span class="text-[10px] font-semibold uppercase tracking-[.25em] text-amber-300">Account Activity</span><h1 class="mt-2 font-display text-2xl font-semibold">Riwayat Belanja</h1><p class="mt-2 text-sm text-stone-500">Transaksi dan poin BV yang Anda peroleh.</p></div>
    <div class="space-y-4">
        <?php foreach ($orders as $order): ?>
            <article class="panel rounded-2xl p-5">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#2b2722] pb-4"><div><p class="font-mono text-sm text-amber-300"><?= esc($order['invoice_number']) ?></p><p class="mt-1 text-xs text-stone-600"><?= esc($order['created_at']) ?></p></div><span class="rounded-full bg-emerald-400/10 px-3 py-1 text-xs text-emerald-300"><?= esc(ucfirst($order['status'])) ?></span></div>
                <div class="mt-4 space-y-2"><?php foreach ($order['items'] as $item): ?><div class="flex items-center justify-between gap-3 text-sm"><div class="flex items-center gap-3"><img src="<?= esc(base_url('images/products/' . (int) $item['product_id'] . '.jpeg'), 'attr') ?>" alt="<?= esc($item['product_name']) ?>" class="h-11 w-11 rounded-lg border border-[#2b2722] object-cover"><span class="text-stone-300"><?= esc($item['product_name']) ?> <span class="text-stone-600">× <?= esc((string) $item['quantity']) ?></span></span></div><span class="font-mono text-stone-400">Rp <?= esc(number_format((float) $item['subtotal'], 0, ',', '.')) ?></span></div><?php endforeach; ?></div>
                <div class="mt-4 flex justify-between border-t border-[#2b2722] pt-3 text-sm"><span class="text-stone-500">Total · <?= esc(number_format((float) $order['bv_earned'], 0)) ?> BV</span><strong class="font-mono">Rp <?= esc(number_format((float) $order['total_amount'], 0, ',', '.')) ?></strong></div>
            </article>
        <?php endforeach; ?>
        <?php if (! $orders): ?><section class="panel rounded-2xl p-8 text-center text-sm text-stone-500">Belum ada transaksi. <a class="text-amber-300 hover:underline" href="<?= site_url('member/store') ?>">Mulai belanja →</a></section><?php endif; ?>
    </div>
</main>
<?= view('layouts/footer') ?>

<?= view('layouts/header', ['title' => 'Keranjang — Herbalia Elite']) ?>
<main class="mx-auto max-w-5xl space-y-6 px-5 py-8">
    <div><span class="text-[10px] font-semibold uppercase tracking-[.25em] text-amber-300">Member Store</span><h1 class="mt-2 font-display text-2xl font-semibold">Keranjang Belanja</h1><p class="mt-2 text-sm text-stone-500">Periksa item, gunakan voucher sesuai klaster, lalu checkout.</p></div>
    <?php if (! $items): ?>
        <section class="panel rounded-2xl p-10 text-center"><span class="material-symbols-outlined !text-5xl text-stone-600">shopping_bag</span><h2 class="mt-3 font-display text-lg">Keranjang masih kosong</h2><a href="<?= site_url('member/store') ?>" class="mt-4 inline-block text-sm text-amber-300 hover:underline">Jelajahi Member Store →</a></section>
    <?php else: ?>
        <section class="panel overflow-hidden rounded-2xl">
            <form id="update-cart" method="post" action="<?= site_url('member/cart/update') ?>"><?= csrf_field() ?>
                <div class="divide-y divide-[#2b2722]">
                    <?php foreach ($items as $item): ?>
                        <article class="flex flex-wrap items-center gap-4 p-5">
                            <img src="<?= esc(base_url('images/products/' . (int) $item['id'] . '.jpeg'), 'attr') ?>" alt="<?= esc($item['name']) ?>" class="h-14 w-14 rounded-xl border border-[#2b2722] object-cover">
                            <div class="min-w-[160px] flex-1"><h2 class="font-display text-sm font-semibold"><?= esc($item['name']) ?></h2><p class="mt-1 text-xs text-stone-500">Rp <?= esc(number_format((float) $item['price'], 0, ',', '.')) ?> · <?= esc(number_format((float) $item['bv_points'], 0)) ?> BV/item</p></div>
                            <label class="text-xs text-stone-500">Qty<input class="mt-1 w-20 rounded-lg border-[#39342d] bg-[#100f0d] text-sm text-stone-100" type="number" min="1" max="99" name="quantity[<?= esc((string) $item['id'], 'attr') ?>]" value="<?= esc((string) $item['quantity'], 'attr') ?>"></label>
                            <strong class="w-36 text-right font-mono text-sm">Rp <?= esc(number_format((float) $item['line_total'], 0, ',', '.')) ?></strong>
                            <button type="submit" form="remove-cart-<?= esc((string) $item['id'], 'attr') ?>" class="text-xs text-red-300 hover:underline">Hapus</button>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="flex justify-end border-t border-[#2b2722] p-4"><button class="rounded-lg border border-[#39342d] px-4 py-2 text-xs text-stone-300 hover:border-amber-300">Perbarui Keranjang</button></div>
            </form>
            <?php foreach ($items as $item): ?><form id="remove-cart-<?= esc((string) $item['id'], 'attr') ?>" class="hidden" method="post" action="<?= site_url('member/cart/remove/' . $item['id']) ?>"><?= csrf_field() ?></form><?php endforeach; ?>
        </section>
        <section class="panel ml-auto max-w-md rounded-2xl p-5">
            <h2 class="font-display font-semibold">Ringkasan Checkout</h2>
            <div class="mt-4 flex justify-between text-sm text-stone-400"><span>Subtotal</span><span class="font-mono">Rp <?= esc(number_format((float) $subtotal, 0, ',', '.')) ?></span></div>
            <form class="mt-5 space-y-4" method="post" action="<?= site_url('member/checkout') ?>">
                <?= csrf_field() ?>
                <label class="block text-xs font-semibold text-stone-400">Voucher diskon</label>
                <select name="voucher" class="w-full rounded-xl border-[#39342d] bg-[#100f0d] text-sm text-stone-100">
                    <option value="none">Tanpa voucher</option>
                    <option value="HE10">Voucher Member · Diskon 10%</option>
                    <?php if ((int) ($user['current_cluster_id'] ?? 1) >= 2): ?><option value="HE25">Voucher Active Consumer · Diskon 25%</option><?php endif; ?>
                </select>
                <p class="text-[11px] leading-5 text-stone-600">Voucher 10% tersedia untuk seluruh member. Diskon 25% hanya untuk Klaster 2 ke atas. BV dihitung dari nilai produk.</p>
                <button class="w-full rounded-xl bg-amber-400 px-5 py-3 text-sm font-bold text-stone-950 hover:bg-amber-300">Checkout & Bayar</button>
            </form>
        </section>
    <?php endif; ?>
</main>
<?= view('layouts/footer') ?>

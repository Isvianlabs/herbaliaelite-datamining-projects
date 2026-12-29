<?= view('layouts/header', ['title' => esc($product['name']) . ' — Herbalia Elite']) ?>
<main class="mx-auto max-w-6xl space-y-8 px-5 py-8">
    <a class="text-xs text-stone-500 hover:text-amber-300" href="<?= site_url('member/store') ?>">← Kembali ke Store</a>
    <section class="grid gap-6 lg:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border border-[#2b2722] bg-[#181613]">
            <img src="<?= esc(base_url('images/products/' . (int) $product['id'] . '.jpeg'), 'attr') ?>" alt="<?= esc($product['name']) ?>" class="h-full min-h-[340px] w-full object-cover">
        </div>
        <article class="panel flex flex-col justify-center rounded-2xl p-7">
            <span class="text-xs uppercase tracking-widest text-amber-300"><?= esc($product['category_name']) ?> · <?= esc(number_format((float) $product['bv_points'], 0)) ?> BV</span>
            <h1 class="mt-3 font-display text-3xl font-semibold"><?= esc($product['name']) ?></h1>
            <p class="mt-4 leading-7 text-stone-400"><?= esc($product['description']) ?></p>
            <p class="mt-7 font-mono text-2xl text-amber-200">Rp <?= esc(number_format((float) $product['price'], 0, ',', '.')) ?></p>
            <p class="mt-2 text-xs text-stone-500">Stok tersedia <?= esc((string) $product['stock']) ?></p>
            <form class="mt-6 flex items-end gap-3" method="post" action="<?= site_url('member/cart/add/' . $product['id']) ?>"><?= csrf_field() ?><label class="text-xs text-stone-500">Kuantitas<input class="mt-1 block w-24 rounded-lg border-[#39342d] bg-[#100f0d] text-sm text-stone-100" name="quantity" type="number" min="1" max="99" value="1"></label><button class="rounded-xl bg-amber-400 px-5 py-3 text-sm font-bold text-stone-950 hover:bg-amber-300">Tambah ke Keranjang</button></form>
        </article>
    </section>
    <section>
        <h2 class="font-display text-lg font-semibold">Rekomendasi FP-Growth untuk Produk Ini</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <?php foreach ($recommendations as $rule): ?>
                <?php $otherName = (int) $rule['antecedent_product_id'] === (int) $product['id'] ? $rule['consequent_name'] : $rule['antecedent_name']; $otherSlug = (int) $rule['antecedent_product_id'] === (int) $product['id'] ? $rule['consequent_slug'] : $rule['antecedent_slug']; ?>
                <?php $otherId = (int) $rule['antecedent_product_id'] === (int) $product['id'] ? (int) $rule['consequent_product_id'] : (int) $rule['antecedent_product_id']; ?>
                <a class="panel flex items-center gap-4 rounded-xl p-3 hover:border-amber-300/50" href="<?= site_url('member/product/' . $otherSlug) ?>">
                    <img src="<?= esc(base_url('images/products/' . $otherId . '.jpeg'), 'attr') ?>" alt="<?= esc($otherName) ?>" class="h-16 w-16 rounded-lg border border-[#2b2722] object-cover">
                    <span class="flex-1"><span class="block text-xs text-stone-500">Sering dibeli bersama</span><strong class="mt-1 block text-sm"><?= esc($otherName) ?></strong></span>
                    <span class="text-right text-xs text-amber-300"><?= esc(number_format((float) $rule['confidence'] * 100, 1)) ?>%<small class="block text-stone-600">Lift <?= esc(number_format((float) $rule['lift_ratio'], 2)) ?></small></span>
                </a>
            <?php endforeach; ?>
            <?php if (! $recommendations): ?><p class="text-sm text-stone-500">Belum ada aturan asosiasi untuk produk ini. Admin dapat menjalankan FP-Growth.</p><?php endif; ?>
        </div>
    </section>
</main>
<?= view('layouts/footer') ?>

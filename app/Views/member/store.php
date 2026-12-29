<?= view('layouts/header', ['title' => 'Store Suplemen — Herbalia Elite']) ?>
<main class="mx-auto max-w-7xl space-y-7 px-5 py-8">
    <div><span class="text-[10px] font-semibold uppercase tracking-[.25em] text-sky-300">Member Store</span><h1 class="mt-2 font-display text-2xl font-semibold">Katalog Suplemen & Nutrisi</h1><p class="mt-2 text-sm text-stone-500">Pilih produk untuk kebutuhan wellness harian Anda.</p></div>
    <nav class="flex flex-wrap gap-2"><a class="rounded-full border px-4 py-2 text-xs <?= $selectedCategory === 0 ? 'border-amber-300 bg-amber-400/10 text-amber-300' : 'border-[#39342d] text-stone-400' ?>" href="<?= site_url('member/store') ?>">Semua Produk</a><?php foreach ($categories as $category): ?><a class="rounded-full border px-4 py-2 text-xs <?= $selectedCategory === (int) $category['id'] ? 'border-amber-300 bg-amber-400/10 text-amber-300' : 'border-[#39342d] text-stone-400' ?>" href="<?= site_url('member/store?category=' . $category['id']) ?>"><?= esc($category['name']) ?></a><?php endforeach; ?></nav>
    <?php if ($recommendations): $recommendation = $recommendations[0]; ?>
        <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-sky-900/60 bg-[#10181b] p-5">
            <div><span class="text-[10px] uppercase tracking-widest text-sky-300">Paket Cerdas · FP-Growth</span><h2 class="mt-2 font-display text-base font-semibold"><?= esc($recommendation['antecedent_name']) ?> + <?= esc($recommendation['consequent_name']) ?></h2><p class="mt-1 text-xs text-stone-400">Confidence <?= esc(number_format((float) $recommendation['confidence'] * 100, 1)) ?>% · Lift <?= esc(number_format((float) $recommendation['lift_ratio'], 2)) ?>×</p></div>
            <form method="post" action="<?= site_url('member/cart/bundle') ?>"><?= csrf_field() ?><input type="hidden" name="products[]" value="<?= esc((string) $recommendation['antecedent_product_id'], 'attr') ?>"><input type="hidden" name="products[]" value="<?= esc((string) $recommendation['consequent_product_id'], 'attr') ?>"><button class="rounded-xl bg-sky-300 px-4 py-3 text-xs font-bold text-sky-950">+ Tambah Paket Sekaligus</button></form>
        </section>
    <?php endif; ?>
    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($products as $product): ?>
            <article class="panel relative flex h-[30rem] flex-col justify-end overflow-hidden rounded-xl">
                <a href="<?= site_url('member/product/' . $product['slug']) ?>" class="absolute inset-x-0 top-0 block h-[85%] overflow-hidden bg-[#100f0d]">
                    <img src="<?= esc(base_url('images/products/' . (int) $product['id'] . '.jpeg'), 'attr') ?>" alt="<?= esc($product['name']) ?>" class="h-full w-full object-cover transition duration-300 hover:scale-105">
                </a>
                <div class="pointer-events-none relative bg-gradient-to-t from-[#181613] via-[#181613]/90 to-transparent p-4 pt-16"><span class="text-[10px] text-stone-300"><?= esc($product['category_name']) ?> · <?= esc(number_format((float) $product['bv_points'], 0)) ?> BV</span><a class="pointer-events-auto block" href="<?= site_url('member/product/' . $product['slug']) ?>"><h2 class="mt-1 min-h-10 font-display text-sm font-semibold"><?= esc($product['name']) ?></h2></a><p class="mt-2 font-mono text-sm">Rp <?= esc(number_format((float) $product['price'], 0, ',', '.')) ?></p><p class="mt-1 text-xs text-stone-400">Stok tersedia: <?= esc((string) $product['stock']) ?></p>
                    <form class="pointer-events-auto mt-3" method="post" action="<?= site_url('member/cart/add/' . $product['id']) ?>"><?= csrf_field() ?><button class="w-full rounded-lg border border-[#39342d] bg-[#100f0d]/80 px-3 py-2 text-xs text-stone-200 hover:border-amber-300 hover:text-amber-300">Tambah ke Keranjang</button></form>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (! $products): ?><p class="col-span-full rounded-xl border border-[#2b2722] p-8 text-center text-sm text-stone-500">Tidak ada produk pada kategori ini.</p><?php endif; ?>
    </section>
</main>
<?= view('layouts/footer') ?>

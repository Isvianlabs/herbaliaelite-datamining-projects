<?= view('layouts/header', ['title' => 'Kelola Produk — Herbalia Elite']) ?>
<main class="mx-auto max-w-7xl space-y-6 px-5 py-8">
    <div><span class="text-[10px] font-semibold uppercase tracking-[.25em] text-amber-300">Member Store</span><h1 class="mt-2 font-display text-2xl font-semibold">Kelola Produk</h1><p class="mt-2 text-sm text-stone-500">Pengelolaan katalog suplemen dan nutrisi.</p></div>
    <section class="panel rounded-2xl p-5">
        <h2 class="font-display font-semibold">Tambah Produk</h2>
        <form class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" method="post" action="<?= site_url('admin/products/create') ?>">
            <?= csrf_field() ?>
            <input name="name" required value="<?= esc(old('name'), 'attr') ?>" placeholder="Nama produk" class="rounded-xl border-[#39342d] bg-[#100f0d] text-sm">
            <select name="category_id" required class="rounded-xl border-[#39342d] bg-[#100f0d] text-sm"><?php foreach ($categories as $category): ?><option value="<?= esc((string) $category['id'], 'attr') ?>"><?= esc($category['name']) ?></option><?php endforeach; ?></select>
            <input name="price" type="number" min="1" step="1" required placeholder="Harga (Rp)" class="rounded-xl border-[#39342d] bg-[#100f0d] text-sm">
            <input name="bv_points" type="number" min="0" step="1" required placeholder="Poin BV" class="rounded-xl border-[#39342d] bg-[#100f0d] text-sm">
            <input name="stock" type="number" min="0" required placeholder="Stok" class="rounded-xl border-[#39342d] bg-[#100f0d] text-sm">
            <input name="description" required placeholder="Deskripsi produk" class="rounded-xl border-[#39342d] bg-[#100f0d] text-sm sm:col-span-2">
            <button class="rounded-xl bg-amber-400 px-5 py-2 text-sm font-bold text-stone-950">Tambah produk</button>
        </form>
    </section>
    <form method="get" action="<?= site_url('admin/products') ?>" class="flex flex-wrap items-center gap-2">
        <input type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari nama produk atau kategori" aria-label="Cari nama produk atau kategori" class="w-full max-w-md rounded-xl border-[#39342d] bg-[#100f0d] text-sm">
        <button class="rounded-xl bg-amber-400 px-5 py-2 text-sm font-bold text-stone-950">Cari</button>
        <?php if ($q !== ''): ?><a href="<?= site_url('admin/products') ?>" class="text-sm text-stone-400 hover:text-amber-300">Reset</a><?php endif; ?>
    </form>
    <section class="grid gap-4 lg:grid-cols-2">
        <?php if (! $products): ?><p class="col-span-full text-center text-sm text-stone-500">Produk tidak ditemukan.</p><?php endif; ?>
        <?php foreach ($products as $product): ?>
            <article class="panel rounded-2xl p-5">
                <div class="mb-4 flex flex-wrap items-start gap-4"><img src="<?= esc(base_url('images/products/' . (int) $product['id'] . '.jpeg'), 'attr') ?>" alt="<?= esc($product['name']) ?>" class="h-72 w-full rounded-xl border border-[#2b2722] bg-[#100f0d] object-contain sm:h-96"><div class="flex-1"><h2 class="font-display font-semibold"><?= esc($product['name']) ?></h2><p class="mt-1 text-xs text-stone-500"><?= esc($product['category_name']) ?> · <?= esc($product['slug']) ?></p></div><span class="rounded-full bg-amber-400/10 px-3 py-1 text-xs text-amber-300"><?= esc(number_format((float) $product['bv_points'], 0)) ?> BV</span></div>
                <form class="grid gap-2 sm:grid-cols-2" method="post" action="<?= site_url('admin/products/update/' . $product['id']) ?>">
                    <?= csrf_field() ?>
                    <label class="text-xs text-stone-500">Nama<input name="name" required value="<?= esc($product['name'], 'attr') ?>" class="mt-1 w-full rounded-lg border-[#39342d] bg-[#100f0d] text-sm text-stone-100"></label>
                    <label class="text-xs text-stone-500">Kategori<select name="category_id" class="mt-1 w-full rounded-lg border-[#39342d] bg-[#100f0d] text-sm text-stone-100"><?php foreach ($categories as $category): ?><option value="<?= esc((string) $category['id'], 'attr') ?>" <?= (int) $category['id'] === (int) $product['category_id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option><?php endforeach; ?></select></label>
                    <label class="text-xs text-stone-500">Harga (Rp)<input name="price" type="number" min="1" step="1" required value="<?= esc((string) $product['price'], 'attr') ?>" class="mt-1 w-full rounded-lg border-[#39342d] bg-[#100f0d] text-sm text-stone-100"></label>
                    <label class="text-xs text-stone-500">BV / Poin<input name="bv_points" type="number" min="0" step="1" required value="<?= esc((string) $product['bv_points'], 'attr') ?>" class="mt-1 w-full rounded-lg border-[#39342d] bg-[#100f0d] text-sm text-stone-100"></label>
                    <label class="text-xs text-stone-500">Stok<input name="stock" type="number" min="0" required value="<?= esc((string) $product['stock'], 'attr') ?>" class="mt-1 w-full rounded-lg border-[#39342d] bg-[#100f0d] text-sm text-stone-100"></label>
                    <label class="text-xs text-stone-500 sm:col-span-2">Deskripsi<input name="description" required value="<?= esc($product['description'], 'attr') ?>" class="mt-1 w-full rounded-lg border-[#39342d] bg-[#100f0d] text-sm text-stone-100"></label>
                    <button class="rounded-lg border border-[#39342d] px-3 py-2 text-sm text-amber-300 hover:border-amber-300">Simpan perubahan</button>
                </form>
                <form class="mt-2 text-right" method="post" action="<?= site_url('admin/products/delete/' . $product['id']) ?>" onsubmit="return confirm('Hapus produk ini?')"><?= csrf_field() ?><button class="text-xs text-red-300 hover:underline">Hapus produk</button></form>
            </article>
        <?php endforeach; ?>
    </section>
</main>
<?= view('layouts/footer') ?>

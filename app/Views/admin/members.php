<?= view('layouts/header', ['title' => 'Kelola Member — Herbalia Elite']) ?>
<main class="mx-auto max-w-7xl space-y-6 px-5 py-8">
    <div><span class="text-[10px] font-semibold uppercase tracking-[.25em] text-amber-300">Network Management</span><h1 class="mt-2 font-display text-2xl font-semibold">Kelola Member</h1><p class="mt-2 text-sm text-stone-500">Buat, perbarui, dan kelola akses akun member.</p></div>
    <section class="panel rounded-2xl p-5">
        <h2 class="font-display font-semibold">Tambah Member</h2>
        <form class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" method="post" action="<?= site_url('admin/members/create') ?>">
            <?= csrf_field() ?>
            <label class="text-xs text-stone-500">Nama lengkap<input name="name" required maxlength="120" value="<?= esc(old('name'), 'attr') ?>" placeholder="Nama lengkap" class="mt-1 w-full rounded-xl border-[#39342d] bg-[#100f0d] text-sm"></label>
            <label class="text-xs text-stone-500">Email<input name="email" type="email" required value="<?= esc(old('email'), 'attr') ?>" placeholder="email@herbalia.id" class="mt-1 w-full rounded-xl border-[#39342d] bg-[#100f0d] text-sm"></label>
            <label class="text-xs text-stone-500">Jenis Kelamin<select name="gender" required class="mt-1 w-full rounded-xl border-[#39342d] bg-[#100f0d] text-sm"><option value="male">Laki-laki</option><option value="female">Perempuan</option></select></label>
            <label class="text-xs text-stone-500">Direct / Sponsor
                <select name="sponsor_id" class="mt-1 w-full rounded-xl border-[#39342d] bg-[#100f0d] text-sm">
                    <option value="">Tanpa sponsor</option>
                    <?php foreach ($sponsors as $sponsor): ?><option value="<?= esc((string) $sponsor['id'], 'attr') ?>"><?= esc($sponsor['name']) ?> (<?= esc($sponsor['email']) ?>)</option><?php endforeach; ?>
                </select>
            </label>
            <label class="text-xs text-stone-500">Klaster K-Means
                <select name="current_cluster_id" class="mt-1 w-full rounded-xl border-[#39342d] bg-[#100f0d] text-sm">
                    <option value="">Belum diklaster</option>
                    <?php foreach ($tiers as $tier): ?><option value="<?= esc((string) $tier['id'], 'attr') ?>">Klaster <?= esc((string) $tier['id']) ?> · <?= esc($tier['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <button class="mt-auto rounded-xl bg-amber-400 px-5 py-3 text-sm font-bold text-stone-950">Buat akun</button>
        </form>
        <p class="mt-3 text-xs text-stone-600">Kata sandi awal untuk akun baru: password123.</p>
    </section>
    <form method="get" action="<?= site_url('admin/members') ?>" class="flex flex-wrap items-center gap-2">
        <input type="search" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari nama atau email member" aria-label="Cari nama atau email member" class="w-full max-w-md rounded-xl border-[#39342d] bg-[#100f0d] text-sm">
        <button class="rounded-xl bg-amber-400 px-5 py-2 text-sm font-bold text-stone-950">Cari</button>
        <label class="flex items-center gap-2 text-sm text-stone-400">Tampilkan
            <select name="per_page" onchange="this.form.submit()" class="rounded-xl border-[#39342d] bg-[#100f0d] text-sm text-stone-100"><?php foreach ([10, 25, 50, 100] as $size): ?><option value="<?= $size ?>" <?= $pager['perPage'] === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select>
            data
        </label>
        <?php if ($q !== ''): ?><a href="<?= site_url('admin/members') ?>" class="text-sm text-stone-400 hover:text-amber-300">Reset</a><?php endif; ?>
    </form>
    <section class="panel overflow-x-auto rounded-2xl">
        <table class="w-full min-w-[780px] text-left text-sm">
            <thead class="border-b border-[#2b2722] bg-[#211e19] text-xs text-stone-400"><tr><th class="px-5 py-3">Member</th><th class="px-5 py-3">Jenis Kelamin</th><th class="px-5 py-3">Direct / Sponsor</th><th class="px-5 py-3">Level</th><th class="px-5 py-3">Performa</th><th class="px-5 py-3">Ubah Data</th><th class="px-5 py-3"></th></tr></thead>
            <tbody class="divide-y divide-[#2b2722]">
            <?php foreach ($members as $member): ?>
                <tr>
                    <td class="px-5 py-3 text-stone-200"><span class="block"><?= esc($member['name']) ?></span><span class="text-xs text-stone-600"><?= esc($member['email']) ?></span><span class="block text-xs <?= (float) $member['total_purchase'] >= (new \Config\RewardRules())->activationPurchase ? 'text-emerald-300">Aktif' : 'text-stone-500">Belum aktif' ?></span></td>
                    <td class="px-5 py-3 text-stone-400"><?= esc(($member['gender'] ?? 'male') === 'female' ? 'Perempuan' : 'Laki-laki') ?></td>
                    <td class="px-5 py-3 text-stone-400">
                        <?php
                            $sponsorName = 'Tanpa sponsor';
                            foreach ($sponsors as $sponsor) {
                                if ((int) $sponsor['id'] === (int) ($member['sponsor_id'] ?? 0)) {
                                    $sponsorName = $sponsor['name'];
                                    break;
                                }
                            }
                        ?>
                        <?= esc($sponsorName) ?>
                    </td>
                    <td class="px-5 py-3 text-stone-400"><?= esc($member['current_cluster_id'] ? 'Klaster ' . $member['current_cluster_id'] : 'Belum diklaster') ?></td>
                    <td class="px-5 py-3 text-stone-400"><span class="block font-mono">Rp <?= esc(number_format((float) $member['total_purchase'], 0, ',', '.')) ?></span><span class="text-xs"><?= esc((string) $member['order_frequency']) ?> order · <?= esc((string) $member['active_downlines']) ?> direct aktif</span></td>
                    <td class="px-5 py-3">
                        <form class="grid min-w-[430px] grid-cols-2 gap-2" method="post" action="<?= site_url('admin/members/update/' . $member['id']) ?>">
                            <?= csrf_field() ?>
                            <input name="name" required value="<?= esc($member['name'], 'attr') ?>" aria-label="Nama member" class="rounded-lg border-[#39342d] bg-[#100f0d] px-2 py-1 text-xs">
                            <input name="email" type="email" required value="<?= esc($member['email'], 'attr') ?>" aria-label="Email member" class="rounded-lg border-[#39342d] bg-[#100f0d] px-2 py-1 text-xs">
                            <select name="gender" required aria-label="Jenis kelamin" class="rounded-lg border-[#39342d] bg-[#100f0d] px-2 py-1 text-xs"><option value="male" <?= ($member['gender'] ?? 'male') === 'male' ? 'selected' : '' ?>>Laki-laki</option><option value="female" <?= ($member['gender'] ?? 'male') === 'female' ? 'selected' : '' ?>>Perempuan</option></select>
                            <select name="sponsor_id" aria-label="Direct sponsor" class="rounded-lg border-[#39342d] bg-[#100f0d] px-2 py-1 text-xs"><option value="">Tanpa sponsor</option><?php foreach ($sponsors as $sponsor): ?><option value="<?= esc((string) $sponsor['id'], 'attr') ?>" <?= (int) $sponsor['id'] === (int) ($member['sponsor_id'] ?? 0) ? 'selected' : '' ?><?= (int) $sponsor['id'] === (int) $member['id'] ? ' disabled' : '' ?>><?= esc($sponsor['name']) ?></option><?php endforeach; ?></select>
                            <select name="current_cluster_id" aria-label="Klaster" class="rounded-lg border-[#39342d] bg-[#100f0d] px-2 py-1 text-xs"><option value="">Belum diklaster</option><?php foreach ($tiers as $tier): ?><option value="<?= esc((string) $tier['id'], 'attr') ?>" <?= (int) $tier['id'] === (int) ($member['current_cluster_id'] ?? 0) ? 'selected' : '' ?>>Klaster <?= esc((string) $tier['id']) ?></option><?php endforeach; ?></select>
                            <input name="active_downlines" type="number" min="0" required value="<?= esc((string) ($member['active_downlines'] ?? 0), 'attr') ?>" aria-label="Direct aktif" class="rounded-lg border-[#39342d] bg-[#100f0d] px-2 py-1 text-xs">
                            <input name="total_purchase" type="number" min="0" step="0.01" required value="<?= esc((string) ($member['total_purchase'] ?? 0), 'attr') ?>" aria-label="Total belanja" class="rounded-lg border-[#39342d] bg-[#100f0d] px-2 py-1 text-xs">
                            <input name="bv_points" type="number" min="0" step="0.01" required value="<?= esc((string) ($member['bv_points'] ?? 0), 'attr') ?>" aria-label="Poin BV" class="rounded-lg border-[#39342d] bg-[#100f0d] px-2 py-1 text-xs">
                            <button class="col-span-2 rounded-lg border border-[#39342d] px-3 py-1 text-xs text-amber-300 hover:border-amber-300">Simpan perubahan</button>
                        </form>
                    </td>
                    <td class="px-5 py-3"><form method="post" action="<?= site_url('admin/members/delete/' . $member['id']) ?>" onsubmit="return confirm('Hapus akun member ini?')"><?= csrf_field() ?><button class="text-xs text-red-300 hover:underline">Hapus</button></form></td>
                </tr>
            <?php endforeach; ?>
            <?php if (! $members): ?><tr><td class="px-5 py-8 text-center text-stone-500" colspan="6"><?= $q === '' ? 'Belum ada data member.' : 'Member tidak ditemukan.' ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
    <?= view('layouts/pagination', ['pager' => $pager, 'q' => $q, 'url' => 'admin/members']) ?>
</main>
<?= view('layouts/footer') ?>

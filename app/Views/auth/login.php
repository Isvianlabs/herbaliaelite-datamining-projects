<?= view('layouts/header', ['title' => 'Masuk — Herbalia Elite']) ?>
<div class="pointer-events-none absolute left-1/2 top-0 -z-0 h-72 w-[700px] -translate-x-1/2 rounded-full bg-amber-400/10 blur-[120px]"></div>
<header class="relative z-10 mx-auto flex w-full max-w-6xl items-center justify-between px-5 py-7">
    <a href="<?= site_url('login') ?>" class="flex items-center gap-3">
        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-400 text-stone-950"><span class="material-symbols-outlined">spa</span></span>
        <span><strong class="block font-display text-base text-white">Herbalia Elite</strong><small class="text-xs text-stone-500">Wellness Network & K-Means Reward</small></span>
    </a>
    <span class="rounded-full border border-[#2b2722] bg-[#181613] px-4 py-2 text-xs text-stone-300"><i class="mr-2 inline-block h-2 w-2 rounded-full bg-emerald-400"></i>1 Gerbang Login Terpadu</span>
</header>
<main class="relative z-10 mx-auto grid w-full max-w-6xl items-center gap-7 px-5 pb-12 pt-4 lg:grid-cols-2">
    <section class="panel rounded-2xl p-7 shadow-2xl shadow-black/30 sm:p-9">
        <span class="text-xs font-semibold uppercase tracking-[.22em] text-amber-300">Member & administrator access</span>
        <h1 class="mt-3 font-display text-3xl font-semibold text-stone-100">Masuk ke Portal Herbalia</h1>
        <p class="mt-3 text-sm leading-6 text-stone-400">Gunakan satu akun. Sistem akan mengarahkan Anda otomatis ke Admin Dashboard atau Member Portal sesuai hak akses.</p>
        <form class="mt-6 space-y-4" method="post" action="<?= site_url('login') ?>">
            <?= csrf_field() ?>
            <label class="block">
                <span class="mb-2 block text-xs font-semibold text-stone-300">Email akun</span>
                <span class="relative block"><span class="material-symbols-outlined absolute left-3 top-3 text-stone-500">mail</span>
                    <input id="email" name="email" type="email" value="<?= esc(old('email'), 'attr') ?>" required autocomplete="username" class="w-full rounded-xl border border-[#39342d] bg-[#100f0d] py-3 pl-11 pr-4 text-sm text-stone-100 placeholder:text-stone-600 focus:border-amber-400 focus:ring-amber-400" placeholder="nama@herbalia.id">
                </span>
            </label>
            <label class="block">
                <span class="mb-2 block text-xs font-semibold text-stone-300">Kata sandi</span>
                <span class="relative block"><span class="material-symbols-outlined absolute left-3 top-3 text-stone-500">lock</span>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-[#39342d] bg-[#100f0d] py-3 pl-11 pr-12 text-sm text-stone-100 focus:border-amber-400 focus:ring-amber-400" placeholder="Masukkan kata sandi">
                    <button type="button" onclick="togglePassword()" aria-label="Tampilkan kata sandi" class="material-symbols-outlined absolute right-3 top-3 text-stone-500 hover:text-amber-300">visibility</button>
                </span>
            </label>
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-amber-400 px-5 py-3.5 text-sm font-bold text-stone-950 transition hover:bg-amber-300">
                Masuk Sekarang <span class="material-symbols-outlined">arrow_forward</span>
            </button>
        </form>
    </section>
    <section class="space-y-5">
        <div class="relative flex min-h-[270px] flex-col justify-end overflow-hidden rounded-2xl border border-[#3b3426] bg-[#13110e] p-7">
            <img src="<?= esc(base_url('images/villa.jpeg'), 'attr') ?>" alt="Grand Reward 1 Unit Villa" class="absolute inset-0 h-full w-full object-cover opacity-60">
            <div class="absolute inset-0 bg-gradient-to-t from-[#13110e] via-[#13110e]/35 to-transparent"></div>
            <div class="relative">
                <span class="mb-3 w-fit rounded-full border border-amber-300/30 bg-black/20 px-3 py-1 text-[10px] font-semibold uppercase tracking-widest text-amber-200">Super Tier · Crown Director</span>
                <h2 class="font-display text-2xl font-semibold">Grand Reward: 1 Unit Villa</h2>
                <p class="mt-2 max-w-md text-sm leading-6 text-stone-300">Setiap transaksi suplemen dan pertumbuhan jaringan dianalisis untuk membuka perjalanan menuju hadiah puncak.</p>
            </div>
        </div>
        <div class="panel rounded-2xl p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-display text-base font-semibold">Skema 5 Klaster K-Means</h2><span class="text-[10px] uppercase tracking-widest text-amber-300">Auto Clustering</span>
            </div>
            <div class="divide-y divide-[#2b2722]">
                <?php foreach ([
                    ['1', 'Passive Member', 'Voucher Diskon 10%'],
                    ['2', 'Active Consumer', 'Diskon 25% + Cashback Rp 250.000'],
                    ['3', 'Rising Star', 'Tunai Rp 2.500.000 + Voucher Produk'],
                    ['4', 'Top Leader', 'Tunai Rp 25.000.000 / Tour Luar Negeri'],
                    ['5', 'Crown Director', 'Grand Reward: 1 Unit Villa'],
                ] as [$number, $name, $reward]): ?>
                    <div class="flex items-center justify-between gap-3 py-3 text-xs">
                        <span class="<?= $number === '3' ? 'text-amber-300' : 'text-stone-200' ?>"><?= esc($number . '. ' . $name) ?></span>
                        <span class="text-right text-stone-500"><?= esc($reward) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>
<script>
function fillDemo(role) {
    document.getElementById('email').value =
        role === 'admin' ? 'admin@herbalia.id' : 'member1@herbalia.id';
}
function togglePassword() {
    const input = document.getElementById('password');
    input.type = input.type === 'password' ? 'text' : 'password';
}
</script>
<?= view('layouts/footer') ?>

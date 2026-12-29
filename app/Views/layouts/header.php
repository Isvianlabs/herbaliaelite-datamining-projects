<!doctype html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Herbalia Elite') ?></title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: {
                colors: { background: '#0e0d0b', card: '#181613', line: '#2b2722', gold: '#fbbf24' },
                fontFamily: { display: ['Sora', 'sans-serif'], body: ['Instrument Sans', 'sans-serif'] }
            }}
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Sora:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@300..700,0..1&display=block" rel="stylesheet">
    <style>
        body { background: #0e0d0b; color: #eee9df; font-family: "Instrument Sans", sans-serif; }
        .panel { background: #181613; border: 1px solid #2b2722; }
        .material-symbols-outlined { vertical-align: middle; font-size: 20px; }
        [hidden] { display: none !important; }
    </style>
</head>
<body class="min-h-screen bg-background text-stone-100 antialiased">
<?php $currentRole = session()->get('role'); ?>
<?php if ($currentRole): ?>
<header class="sticky top-0 z-30 border-b border-[#2b2722] bg-[#0e0d0b]/95 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-5">
        <a href="<?= site_url($currentRole === 'admin' ? 'admin/dashboard' : 'member/dashboard') ?>" class="flex items-center gap-3">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-400 text-stone-950"><span class="material-symbols-outlined">spa</span></span>
            <span><strong class="block font-display text-sm text-stone-50">Herbalia Elite</strong><small class="text-xs text-stone-500"><?= $currentRole === 'admin' ? 'Admin & Data Mining' : 'Wellness Member Portal' ?></small></span>
        </a>
            <nav class="hidden items-center gap-1 md:flex">
                <?php
                $menu = $currentRole === 'admin'
                    ? [
                        'Dashboard' => ['admin/dashboard'],
                        'Member'    => ['admin/members'],
                        'Produk'    => ['admin/products'],
                        'Transaksi' => ['admin/transactions'],
                        'Bonus'     => ['admin/bonuses'],
                    ]
                    : [
                        'Rewards'  => ['member/dashboard'],
                        'Store'    => ['member/store', 'member/product/*'],
                        'Jaringan' => ['member/network'],
                        'Belanja'  => ['member/orders'],
                    ];
                ?>
                <?php foreach ($menu as $label => $paths): ?>
                    <?php
                    $active = false;
                    foreach ($paths as $path) {
                        $active = $active || url_is($path);
                    }
                    ?>
                    <a class="rounded-lg px-3 py-2 text-sm <?= $active ? 'bg-amber-400/10 font-semibold text-amber-300' : 'text-stone-300 hover:bg-[#181613]' ?>"
                    href="<?= site_url($paths[0]) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
                <?php endforeach; ?>

                <?php if ($currentRole !== 'admin'): ?>
                    <a class="rounded-lg px-3 py-2 text-sm text-amber-300 <?= url_is('member/cart') ? 'bg-amber-400/10 font-semibold' : 'hover:bg-[#181613]' ?>" href="<?= site_url('member/cart') ?>"><span class="material-symbols-outlined">shopping_bag</span> <?= (int) (array_sum(session()->get('cart') ?? [])) ?></a>
                <?php endif; ?>
            </nav>
        <div class="flex items-center gap-3">
            <span class="hidden text-sm text-stone-300 sm:block"><?= esc(session()->get('name')) ?></span>
            <form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button class="rounded-lg border border-[#39342d] px-3 py-2 text-xs text-stone-300 hover:border-amber-400 hover:text-amber-300" type="submit">Keluar</button></form>
        </div>
    </div>
</header>
<?php endif; ?>
<?php if ($message = session()->getFlashdata('success')): ?>
<div class="mx-auto mt-4 max-w-7xl px-5"><div role="status" class="rounded-xl border border-emerald-900 bg-emerald-950/70 px-4 py-3 text-sm text-emerald-200"><?= esc($message) ?></div></div>
<?php endif; ?>
<?php if ($message = session()->getFlashdata('error')): ?>
<div class="mx-auto mt-4 max-w-7xl px-5"><div role="alert" class="rounded-xl border border-red-900 bg-red-950/60 px-4 py-3 text-sm text-red-200"><?= esc($message) ?></div></div>
<?php endif; ?>
<?php if ($errors = session()->getFlashdata('errors')): ?>
<div class="mx-auto mt-4 max-w-7xl px-5"><div role="alert" class="rounded-xl border border-red-900 bg-red-950/60 px-4 py-3 text-sm text-red-200"><ul class="list-inside list-disc"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>

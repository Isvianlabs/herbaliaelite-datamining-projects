<?php
$link = static fn (int $page): string => site_url($url) . '?' . http_build_query(['q' => $q, 'per_page' => $pager['perPage'], 'page' => $page]);
$numbers = array_unique(array_filter(
    [1, $pager['page'] - 2, $pager['page'] - 1, $pager['page'], $pager['page'] + 1, $pager['page'] + 2, $pager['pages']],
    static fn (int $n): bool => $n >= 1 && $n <= $pager['pages']
));
sort($numbers);
$base = 'rounded-lg border px-3 py-2 text-xs ';
$idle = $base . 'border-[#39342d] text-stone-400 hover:border-amber-300';
$previous = 0;
?>
<div class="flex flex-wrap items-center justify-between gap-3">
    <p class="text-xs text-stone-500">Menampilkan <?= $pager['total'] ? $pager['offset'] + 1 : 0 ?>&ndash;<?= min($pager['offset'] + $pager['perPage'], $pager['total']) ?> dari <?= number_format($pager['total'], 0, ',', '.') ?> data</p>
    <nav class="flex flex-wrap items-center gap-1" aria-label="Halaman">
        <?php if ($pager['page'] > 1): ?><a class="<?= $idle ?>" href="<?= esc($link($pager['page'] - 1), 'attr') ?>">&lsaquo; Sebelumnya</a><?php endif; ?>
        <?php foreach ($numbers as $n): ?>
            <?php if ($n - $previous > 1): ?><span class="px-1 text-stone-600">&hellip;</span><?php endif; ?>
            <a class="<?= $n === $pager['page'] ? $base . 'border-amber-300 bg-amber-400/10 text-amber-300' : $idle ?>" href="<?= esc($link($n), 'attr') ?>"><?= $n ?></a>
            <?php $previous = $n; ?>
        <?php endforeach; ?>
        <?php if ($pager['page'] < $pager['pages']): ?><a class="<?= $idle ?>" href="<?= esc($link($pager['page'] + 1), 'attr') ?>">Berikutnya &rsaquo;</a><?php endif; ?>
    </nav>
</div>

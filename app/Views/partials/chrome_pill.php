<?php
// Header link status. $snap = Telemetry::snapshot() or null (page without data)
$state = $snap['state'] ?? 'waiting';
$p = [
    'live'    => ['rgba(131,246,224,.3)', 'rgba(101,218,196,.5)', '#009482', '#00201b', true],
    'stale'   => ['#FEF3C7', '#FCD34D', '#B45309', '#78350F', false],
    'waiting' => ['#F3F4F6', '#D1D5DB', '#9CA3AF', '#374151', false],
    'setup'   => ['#FFDAD6', '#FCA5A5', '#BA1A1A', '#93000A', false],
    'error'   => ['#FFDAD6', '#FCA5A5', '#BA1A1A', '#93000A', false],
][$state] ?? ['#F3F4F6', '#D1D5DB', '#9CA3AF', '#374151', false];
$title = $state === 'setup' ? 'Supabase tables not found: run database/schema.sql in the SQL Editor' : '';
?>
<div class="flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border" style="background:<?= $p[0] ?>;border-color:<?= $p[1] ?>" title="<?= e($title) ?>">
  <span class="relative flex h-2 w-2">
    <?php if ($p[4]): ?><span class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-75" style="background:<?= $p[2] ?>"></span><?php endif; ?>
    <span class="relative inline-flex rounded-full h-2 w-2" style="background:<?= $p[2] ?>"></span>
  </span>
  <span class="font-label-mono-sm text-label-mono-sm font-semibold tracking-wide" style="color:<?= $p[3] ?>"><?= e($snap['text'] ?? '—') ?></span>
</div>

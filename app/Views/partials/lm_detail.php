<?php
// Detail panel of one record. $r = decoded record or null, $label = 'Latest point' | 'Selected point'
$s = surface($r['surface'] ?? 'unknown');
$v = fn($x) => $x === null ? '—' : $x;
$rows = [
    'Time'              => $r ? fmt_time($r['ts']) : '—',
    'Position'          => $r ? fmt_pos($r['lat'], $r['lon']) : '—',
    'Impedance'         => $r && $r['z_mv'] !== null ? number_format($r['z_mv'] / 1000, 3) . ' V' : '—',
    'Reflectance ratio' => $r && $r['R'] !== null ? number_format($r['R'], 2) : '—',
    'Temperature'       => $r && $r['temp'] !== null ? number_format($r['temp'], 2) . ' °C' : '—',
    'Acceleration'      => $r && $r['az'] !== null ? 'z ' . number_format($r['az'], 2) . ' g' : '—',
];
?>
<div class="px-4 py-3 border-b border-outline-variant/30 flex items-center justify-between shrink-0">
  <div class="flex items-center gap-2">
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-label-mono-sm text-label-mono-sm font-semibold border" style="color:<?= $s['color'] ?>;background:<?= $s['color'] ?>1A;border-color:<?= $s['color'] ?>55">
      <span class="material-symbols-outlined text-[14px]"><?= $s['icon'] ?></span>
      <span><?= $r ? e($s['label']) : 'No data' ?></span>
    </span>
    <span class="font-body-sm text-body-sm text-on-surface-variant"><?= e($label) ?></span>
  </div>
  <button class="w-7 h-7 rounded flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition" data-detail-close title="Back to latest point">
    <span class="material-symbols-outlined text-[18px]">close</span>
  </button>
</div>
<div class="px-4 py-3 flex flex-col divide-y divide-outline-variant/20 shrink-0">
  <?php foreach ($rows as $name => $val): ?>
  <div class="flex items-center justify-between py-2">
    <span class="font-body-sm text-body-sm text-on-surface-variant"><?= e($name) ?></span>
    <span class="font-label-mono-md text-label-mono-md text-on-surface"><?= e($val) ?></span>
  </div>
  <?php endforeach; ?>
  <div class="flex items-center justify-between py-2">
    <span class="font-body-sm text-body-sm text-on-surface-variant">Slip</span>
    <span class="font-label-mono-md text-label-mono-md flex items-center gap-1" style="color:<?= $r && $r['slip'] ? '#BA1A1A' : '#009482' ?>">
      <span class="w-1.5 h-1.5 rounded-full" style="background:currentColor"></span><?= $r ? ($r['slip'] ? 'Slip detected' : 'None') : '—' ?>
    </span>
  </div>
  <div class="flex items-center justify-between py-2">
    <span class="font-body-sm text-body-sm text-on-surface-variant">Record</span>
    <span class="font-label-mono-md text-label-mono-md text-on-surface"><?= $r ? 'seq ' . e($r['seq']) : '—' ?></span>
  </div>
  <?php if ($r && $r['faults']): ?>
  <div class="flex items-center justify-between py-2">
    <span class="font-body-sm text-body-sm text-on-surface-variant">Faults</span>
    <span class="font-label-mono-md text-label-mono-md text-[#B45309]"><?= e(implode(', ', $r['faults'])) ?></span>
  </div>
  <?php endif; ?>
</div>

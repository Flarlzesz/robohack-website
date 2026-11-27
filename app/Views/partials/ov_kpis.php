<?php
// Five KPI tiles. $ov = Overview::build()
$r = $ov['last'];
$tile = 'h-[112px] bg-[#FFFFFF] rounded-lg p-4 flex flex-col justify-between shadow-sm border border-[#E1E5EA]';
$big = 'font-label-mono-lg text-label-mono-lg font-semibold text-[#111827] tracking-tight';
$sub = 'font-label-mono-sm text-label-mono-sm text-[#6B7280]';
$s = surface($r['surface'] ?? 'unknown');
$fixOk = $r && $r['fix'] > 0 && $r['lat'] !== null;
$slipNow = $r && $ov['slipAt'] !== null && $r['ts'] - $ov['slipAt'] < 2000;
?>
<div class="<?= $tile ?>">
  <span class="font-caption text-caption text-[#6B7280]">Current surface</span>
  <div class="flex items-center gap-2">
    <div class="w-7 h-7 rounded flex items-center justify-center" style="background:<?= $s['tint'] ?>;color:<?= $s['color'] ?>">
      <span class="material-symbols-outlined text-[18px]"><?= $s['icon'] ?></span>
    </div>
    <span class="<?= $big ?>"><?= $r ? e($s['label']) : '—' ?></span>
  </div>
  <span class="<?= $sub ?>"><?= $r ? 'for ' . fmt_dur($ov['run']) : 'waiting for data' ?></span>
</div>
<div class="<?= $tile ?>">
  <span class="font-caption text-caption text-[#6B7280]">GNSS fix</span>
  <div class="flex items-center gap-2">
    <span class="<?= $big ?>"><?= $r ? e(fix_label($r['fix'])) : '—' ?></span>
    <?php if ($r): ?>
    <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full" style="background:<?= $fixOk ? '#DCFCE7' : '#FEF3C7' ?>;color:<?= $fixOk ? '#16A34A' : '#B45309' ?>">
      <span class="w-1.5 h-1.5 rounded-full" style="background:currentColor"></span>
      <span class="font-label-mono-sm text-label-mono-sm font-semibold"><?= $fixOk ? 'OK' : 'DROPOUT' ?></span>
    </div>
    <?php endif; ?>
  </div>
  <span class="<?= $sub ?>"><?= !$r ? '—' : ($fixOk ? e(fmt_pos($r['lat'], $r['lon'])) : 'fix type 0 · no position') ?></span>
</div>
<div class="<?= $tile ?>">
  <span class="font-caption text-caption text-[#6B7280]">Surface temperature</span>
  <div class="flex items-baseline">
    <span class="<?= $big ?>"><?= $r && $r['temp'] !== null ? number_format($r['temp'], 2) : '—' ?></span>
    <span class="font-label-mono-md text-label-mono-md text-[#6B7280] ml-1">°C</span>
  </div>
  <span class="font-caption text-caption text-[#6B7280]"><?= !$r ? '—' : ($r['temp'] === null ? 'sensor absent or invalid' : ($r['temp'] <= 0 ? 'at or below freezing' : 'above freezing')) ?></span>
</div>
<div class="<?= $tile ?>">
  <span class="font-caption text-caption text-[#6B7280]">Record rate</span>
  <div class="flex items-center gap-2">
    <div class="flex items-baseline">
      <span class="<?= $big ?>"><?= number_format($ov['rate'], 1) ?></span>
      <span class="font-label-mono-md text-label-mono-md text-[#6B7280] ml-1">Hz</span>
    </div>
    <span class="w-2 h-2 rounded-full ml-1" style="background:<?= $ov['live'] ? '#16A34A' : '#9CA3AF' ?>"></span>
  </div>
  <span class="font-label-mono-sm text-label-mono-sm" style="color:<?= !$r ? '#6B7280' : ($ov['lost'] ? '#B45309' : '#16A34A') ?>"><?= $r ? $ov['lost'] . ' record' . ($ov['lost'] === 1 ? '' : 's') . ' lost' : '—' ?></span>
</div>
<div class="<?= $tile ?>">
  <span class="font-caption text-caption text-[#6B7280]">Slip</span>
  <div class="flex items-center gap-2">
    <span class="<?= $big ?>" style="<?= $slipNow ? 'color:#BA1A1A' : '' ?>"><?= !$r ? '—' : ($slipNow ? 'Slip!' : 'None') ?></span>
    <span class="w-2 h-2 rounded-full" style="background:<?= !$r ? '#9CA3AF' : ($slipNow ? '#BA1A1A' : '#16A34A') ?>"></span>
  </div>
  <span class="<?= $sub ?>"><?= !$r ? '—' : ($ov['slipAt'] === null ? 'none this session' : 'last slip ' . fmt_ago($ov['now'] - $ov['slipAt']) . ' ago') ?></span>
</div>

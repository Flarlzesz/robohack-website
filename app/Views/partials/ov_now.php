<?php
// "Surface now" card body. $ov = Overview::build()
$r = $ov['last'];
$s = surface($r['surface'] ?? 'unknown');
$row = function (string $label, string $value) { ?>
  <div class="flex justify-between items-center py-2"><span class="font-body-sm text-body-sm text-[#4B5563]"><?= e($label) ?></span><span class="font-label-mono-md text-label-mono-md font-semibold text-[#111827]"><?= e($value) ?></span></div>
<?php };
?>
<div class="flex items-center gap-4">
  <div class="w-14 h-14 rounded-full text-white flex items-center justify-center shadow-sm shrink-0" style="background:<?= $s['color'] ?>">
    <span class="material-symbols-outlined text-[32px]"><?= $s['icon'] ?></span>
  </div>
  <div class="flex flex-col">
    <span class="font-headline-xl text-headline-xl font-bold text-[#111827] tracking-tight leading-none mb-1"><?= $r ? e($s['label']) : '—' ?></span>
    <span class="font-body-sm text-body-sm text-[#6B7280]"><?= $r && $r['faults'] ? 'Faults: ' . e(implode(', ', $r['faults'])) : 'Classifier output (bridge)' ?></span>
  </div>
</div>
<div class="w-full border-t border-[#E1E5EA]"></div>
<div class="flex flex-col divide-y divide-[#F1F3F5]">
  <?php
  $row('Reflectance ratio', $r && $r['R'] !== null ? number_format($r['R'], 2) : '—');
  $row('Impedance', $r && $r['z_mv'] !== null ? number_format($r['z_mv'] / 1000, 3) . ' V' : '—');
  $row('Time on this surface', $r ? fmt_dur($ov['run']) : '—');
  $row('Bench truth', $r && $r['truth'] ? surface($r['truth'])['label'] : '—');
  ?>
</div>

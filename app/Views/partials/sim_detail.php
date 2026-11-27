<?php
// Detail panel of one simulation point. $p = sim_predictions row (+ run_name) or null
$risk = risk($p['risk_level'] ?? null);
$cls  = fn($k, $conf = null) => ($p[$k] ?? null) === null ? '—'
    : surface($p[$k])['label'] . (($p[$conf] ?? null) !== null ? ' · ' . round($p[$conf] * 100) . '%' : '');
$yes  = fn($k) => !isset($p[$k]) || $p[$k] === null ? '—' : ($p[$k] ? 'Yes' : 'No');
$rows = $p ? [
    'Risk score'      => $p['risk_score'] !== null ? $p['risk_score'] . ' / 100' : '—',
    'Surface (fused)' => $cls('surface', 'confidence'),
    'Camera says'     => $cls('camera_class', 'camera_conf'),
    'Sensors say'     => $cls('sensor_class', 'sensor_conf'),
    'Disagreement'    => $yes('disagreement'),
    'Correct surface' => $p['gt_label'] ? surface($p['gt_label'])['label'] . ($p['surface'] ? ($p['surface'] === $p['gt_label'] ? ' ✓' : ' ✗') : '') : '—',
    'Temperature'     => $p['temp_c'] !== null ? number_format($p['temp_c'], 2) . ' °C' : '—',
    'Refreeze risk'   => $yes('refreeze_risk'),
    'Slip'            => $yes('slip'),
    'Position'        => fmt_pos($p['lat'] === null ? null : (float)$p['lat'], $p['lon'] === null ? null : (float)$p['lon']),
    'Sim time'        => $p['t_s'] !== null ? number_format($p['t_s'], 1) . ' s' : '—',
    'Record'          => 'seq ' . $p['seq'],
] : [];
?>
<div class="px-4 py-3 border-b border-outline-variant/30 flex items-center justify-between shrink-0">
  <div class="flex items-center gap-2 min-w-0">
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-label-mono-sm text-label-mono-sm font-semibold border shrink-0" style="color:<?= $risk['color'] ?>;background:<?= $risk['color'] ?>1A;border-color:<?= $risk['color'] ?>55">
      <span class="w-1.5 h-1.5 rounded-full" style="background:currentColor"></span>
      <span><?= $p ? e($risk['label']) . ' risk' : 'No data' ?></span>
    </span>
    <span class="font-body-sm text-body-sm text-on-surface-variant truncate">Simulation<?= $p && $p['run_name'] ? ' · ' . e($p['run_name']) : '' ?></span>
  </div>
  <button class="w-7 h-7 rounded flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition shrink-0" data-detail-close title="Back to latest point">
    <span class="material-symbols-outlined text-[18px]">close</span>
  </button>
</div>
<div class="px-4 py-3 flex flex-col divide-y divide-outline-variant/20 shrink-0">
  <?php foreach ($rows as $name => $val): ?>
  <div class="flex items-center justify-between py-2 gap-3">
    <span class="font-body-sm text-body-sm text-on-surface-variant"><?= e($name) ?></span>
    <span class="font-label-mono-md text-label-mono-md text-on-surface text-right"><?= e($val) ?></span>
  </div>
  <?php endforeach; ?>
</div>

<?php // Recent hazard events, newest first. $ov = Overview::build() ?>
<?php if (!$ov['events']): ?>
<div class="flex-1 flex items-center justify-center font-label-mono-sm text-caption text-[#9CA3AF]">No hazards detected yet</div>
<?php endif; ?>
<?php foreach ($ov['events'] as $ev):
  $s = $ev['type'] === 'slip' ? ['label' => 'Slip', 'icon' => 'warning', 'tint' => '#FFDAD6', 'ink' => '#93000A'] : surface($ev['type']); ?>
<div class="flex items-center justify-between py-2">
  <div class="flex items-center gap-3 min-w-0">
    <div class="w-20 shrink-0">
      <span class="inline-flex items-center justify-center gap-1 w-full py-0.5 rounded-full font-label-mono-sm text-caption font-semibold" style="background:<?= $s['tint'] ?>;color:<?= $s['ink'] ?>">
        <span class="material-symbols-outlined text-[13px]"><?= $s['icon'] ?></span><?= e($s['label']) ?>
      </span>
    </div>
    <span class="font-body-sm text-body-sm text-[#4B5563] truncate"><?= e($ev['lat'] !== null ? fmt_pos($ev['lat'], $ev['lon']) : 'no GNSS fix') ?> · seq <?= e($ev['seq']) ?></span>
  </div>
  <div class="flex items-center gap-3 shrink-0 ml-2 font-label-mono-sm text-label-mono-sm text-[#6B7280]">
    <span><?= fmt_time($ev['ts']) ?></span><span class="text-[#9CA3AF]" title="time before the newest record"><?= fmt_ago($ov['now'] - $ev['ts']) ?></span>
  </div>
</div>
<?php endforeach; ?>

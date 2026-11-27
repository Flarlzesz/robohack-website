<?php
// Four charts, drawn completely on the server. Hover = native SVG tooltips (<title>), no JavaScript.
foreach ($ov['charts'] as $key => $c): $def = $c['def']; ?>
<div class="h-[200px] bg-[#FFFFFF] rounded-lg p-4 flex flex-col justify-between shadow-sm border border-[#E1E5EA] select-none">
  <div class="flex flex-col gap-0.5">
    <div class="flex items-center justify-between gap-2">
      <h3 class="font-headline-sm text-headline-sm font-semibold text-[#1F2937]"><?= e($def['title']) ?></h3>
      <span class="font-label-mono-sm text-label-mono-sm font-semibold text-[#111827] whitespace-nowrap"><?= e($c['head']) ?></span>
    </div>
    <?php if (!empty($def['legend'])): ?>
    <div class="flex items-center gap-x-2 flex-wrap font-label-mono-sm text-[10px] text-[#6B7280] whitespace-nowrap">
      <?php foreach ($def['series'] as $s): ?>
      <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full" style="background:<?= $s[1] ?>"></span><?= e($s[0]) ?></span>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="relative w-full h-[120px] flex">
    <div class="flex flex-col justify-between h-[96px] pr-2 font-label-mono-sm text-caption text-[#9CA3AF] text-right min-w-[44px] whitespace-nowrap">
      <?php foreach ($c['y'] as $l): ?><span><?= e($l) ?></span><?php endforeach; ?>
    </div>
    <div class="relative flex-1 h-[96px]">
      <svg class="rh-chart w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 180 96">
        <line stroke="#F1F3F5" stroke-dasharray="3,3" x1="0" x2="180" y1="0" y2="0" vector-effect="non-scaling-stroke"/>
        <line stroke="#F1F3F5" stroke-dasharray="3,3" x1="0" x2="180" y1="48" y2="48" vector-effect="non-scaling-stroke"/>
        <line stroke="#E5E7EB" x1="0" x2="180" y1="96" y2="96" vector-effect="non-scaling-stroke"/>
        <?php foreach ($c['paths'] as $p): ?>
        <path d="<?= $p['d'] ?>" fill="none" stroke="<?= $p['color'] ?>" stroke-width="<?= $p['width'] ?>"<?= $p['dash'] ? ' stroke-dasharray="' . $p['dash'] . '"' : '' ?> stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
        <?php endforeach; ?>
        <?php foreach ($c['cols'] as $col): ?>
        <rect x="<?= $col['x'] ?>" y="0" width="3" height="96"><title><?= e($col['title']) ?></title></rect>
        <?php endforeach; ?>
      </svg>
      <?php if ($c['empty']): ?>
      <div class="absolute inset-0 flex items-center justify-center font-label-mono-sm text-caption text-[#9CA3AF]">No data</div>
      <?php endif; ?>
      <div class="flex justify-between font-label-mono-sm text-caption text-[#9CA3AF] mt-2 whitespace-nowrap">
        <?php foreach ($c['x'] as $l): ?><span><?= e($l) ?></span><?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>

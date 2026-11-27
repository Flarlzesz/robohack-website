<?php
// Latest camera frame. $frame = frames row or null; $compact = true on the Live Map side panel
$compact = $compact ?? false;
?>
<div class="relative w-full <?= $compact ? 'aspect-video' : 'h-[190px]' ?> rounded overflow-hidden bg-[#1F2937]">
<?php if ($frame): ?>
  <img class="w-full h-full object-cover" alt="Latest camera frame" src="<?= e(Supabase::publicFileUrl('frames', $frame['path'])) ?>"/>
  <div class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded bg-black/75 font-label-mono-sm text-caption text-white"><?= e(fmt_time((float)(new DateTimeImmutable($frame['captured_at']))->format('U.v') * 1000, true)) ?></div>
  <div class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded bg-black/75 font-label-mono-sm text-caption text-white">frame <?= e($frame['id']) ?></div>
<?php else: ?>
  <div class="absolute inset-0 flex flex-col items-center justify-center gap-1.5 text-[#9CA3AF]">
    <span class="material-symbols-outlined text-[24px]">videocam_off</span>
    <span class="font-label-mono-sm text-label-mono-sm">No frames yet</span>
  </div>
<?php endif; ?>
</div>
<div class="font-label-mono-sm text-caption text-[#6B7280] mt-2">
<?php if (!$frame): ?>Frames are uploaded by the bridge on the laptop.
<?php elseif ($frame['seq'] === null): ?>Not matched to a record yet
<?php else: ?>Nearest record: seq <?= e($frame['seq']) ?><?= $frame['offset_ms'] !== null ? ' · ' . ($frame['offset_ms'] >= 0 ? '+' : '') . e($frame['offset_ms']) . ' ms' : '' ?>
<?php endif; ?>
</div>

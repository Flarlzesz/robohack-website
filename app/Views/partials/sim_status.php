<?php
// Simulation section of the Live Map layers panel. $sim = Simulation::snapshot() or null
?>
<?php if (!$sim): ?>
<div class="font-body-sm text-body-sm text-on-surface-variant">No simulation uploaded yet.</div>
<?php else: ?>
<div class="flex items-center justify-between gap-2 font-body-sm text-body-sm">
  <span class="font-medium text-on-surface truncate" title="<?= e($sim['run']['name']) ?>"><?= e($sim['run']['name']) ?></span>
  <?php if ($sim['run']['live']): ?>
  <span class="shrink-0 px-1.5 py-0.5 rounded-full bg-tertiary-fixed/30 font-label-mono-sm text-label-mono-sm text-on-tertiary-fixed">Live</span>
  <?php endif; ?>
</div>
<div class="font-label-mono-sm text-label-mono-sm text-outline"><?= number_format($sim['run']['count']) ?> points</div>
<?php endif; ?>

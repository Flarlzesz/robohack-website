<?php
// Position chip on the Live Map. $r = newest record or null, $lastFix = newest record with a position
$hasPos = $r && $r['fix'] > 0 && $r['lat'] !== null;
$pos = !$r ? 'Waiting for data' : ($hasPos ? fmt_pos($r['lat'], $r['lon'])
     : ($lastFix ? 'Last known ' . fmt_pos($lastFix['lat'], $lastFix['lon']) : 'Waiting for GPS'));
?>
<span class="font-medium tracking-tight"><?= e($pos) ?></span>
<span class="text-outline-variant">·</span>
<span class="font-medium" style="color:<?= $r && !$hasPos ? '#B45309' : '' ?>"><?= $r ? e(fix_label($r['fix'])) : '—' ?></span>

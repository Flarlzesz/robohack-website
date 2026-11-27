<?php $s = $snap['session'] ?? null; ?>
<span><?= e($s ? 'schema rh26 v' . $s['schema_ver'] : 'schema rh26') ?></span>
<span class="text-outline-variant">·</span>
<span><?= number_format($snap['rate'] ?? 0, 1) ?> Hz</span>
<span class="text-outline-variant">·</span>
<span>last seq <?= e($snap['lastSeq'] ?? '—') ?></span>

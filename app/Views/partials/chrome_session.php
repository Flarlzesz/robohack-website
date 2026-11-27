<?php $s = $snap['session'] ?? null; ?>
<?= e($s ? $s['name'] . ' · #' . $s['id'] : (($snap['state'] ?? '') === 'setup' ? 'Supabase not set up' : 'No session')) ?>

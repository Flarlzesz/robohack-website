<?php // $blocks = Overview::timeline(...) ?>
<?php foreach ($blocks as $b): ?>
<div class="h-full absolute top-0" style="left:<?= $b['left'] ?>%;width:<?= $b['width'] ?>%;background:<?= $b['color'] ?>" title="<?= e($b['title']) ?>"></div>
<?php endforeach; ?>

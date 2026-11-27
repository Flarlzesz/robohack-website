<?php
$navigation = require BASE_PATH . '/config/navigation.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> – <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
<link href="https://fonts.googleapis.com" rel="preconnect"/>
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<style>@layer base{html,body{margin:0;padding:0;}body{overscroll-behavior:none;}main>:first-child{margin-top:0!important;}main>:last-child{margin-bottom:0!important;}}::-webkit-scrollbar{display:none;}</style>
<script src="https://cdn.tailwindcss.com"></script>
<script id="tailwind-config">tailwind.config = { darkMode: "class", theme: { extend: { "colors": { "surface-container-high": "#dce9ff", "secondary": "#0051d5", "secondary-fixed": "#dbe1ff", "primary-container": "#131b2e", "primary-fixed-dim": "#bec6e0", "error": "#ba1a1a", "primary-fixed": "#dae2fd", "tertiary": "#000000", "inverse-primary": "#bec6e0", "surface-bright": "#f8f9ff", "on-tertiary-container": "#009482", "background": "#f8f9ff", "primary": "#000000", "surface-dim": "#cbdbf5", "on-primary-fixed": "#131b2e", "surface-variant": "#d3e4fe", "on-background": "#0b1c30", "on-secondary": "#ffffff", "on-primary-container": "#7c839b", "on-tertiary-fixed-variant": "#005046", "outline": "#76777d", "on-surface-variant": "#45464d", "surface-container": "#e5eeff", "surface": "#f8f9ff", "secondary-fixed-dim": "#b4c5ff", "error-container": "#ffdad6", "tertiary-container": "#00201b", "inverse-surface": "#213145", "on-tertiary": "#ffffff", "on-secondary-fixed-variant": "#003ea8", "tertiary-fixed-dim": "#65dac4", "on-error": "#ffffff", "surface-container-highest": "#d3e4fe", "on-surface": "#0b1c30", "on-error-container": "#93000a", "secondary-container": "#316bf3", "surface-container-low": "#eff4ff", "on-primary-fixed-variant": "#3f465c", "surface-tint": "#565e74", "on-secondary-container": "#fefcff", "inverse-on-surface": "#eaf1ff", "tertiary-fixed": "#83f6e0", "on-tertiary-fixed": "#00201b", "on-secondary-fixed": "#00174b", "outline-variant": "#c6c6cd", "surface-container-lowest": "#ffffff", "on-primary": "#ffffff" }, "borderRadius": { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" }, "spacing": { "space-sm": "0.5rem", "gutter-lg": "1rem", "space-xs": "0.25rem", "gutter": "0.75rem", "margin": "1rem", "space-lg": "1rem", "margin-lg": "1.5rem", "space-md": "0.75rem", "space-xl": "1.5rem" }, "fontFamily": { "label-mono-lg": [ "JetBrains Mono" ], "caption": [ "Inter" ], "body-md": [ "Inter" ], "headline-md": [ "Inter" ], "label-mono-sm": [ "JetBrains Mono" ], "body-sm": [ "Inter" ], "label-mono-md": [ "JetBrains Mono" ], "body-lg": [ "Inter" ], "headline-sm": [ "Inter" ], "headline-xl": [ "Inter" ], "headline-lg": [ "Inter" ] }, "fontSize": { "label-mono-lg": [ "18px", { "lineHeight": "24px", "letterSpacing": "-0.02em", "fontWeight": "600" } ], "caption": [ "11px", { "lineHeight": "14px", "fontWeight": "500" } ], "body-md": [ "13px", { "lineHeight": "18px", "fontWeight": "400" } ], "headline-md": [ "15px", { "lineHeight": "20px", "letterSpacing": "-0.01em", "fontWeight": "600" } ], "label-mono-sm": [ "11px", { "lineHeight": "14px", "letterSpacing": "0.01em", "fontWeight": "500" } ], "body-sm": [ "12px", { "lineHeight": "16px", "fontWeight": "400" } ], "label-mono-md": [ "13px", { "lineHeight": "18px", "fontWeight": "500" } ], "body-lg": [ "14px", { "lineHeight": "20px", "fontWeight": "400" } ], "headline-sm": [ "13px", { "lineHeight": "18px", "letterSpacing": "-0.005em", "fontWeight": "600" } ], "headline-xl": [ "24px", { "lineHeight": "32px", "letterSpacing": "-0.02em", "fontWeight": "600" } ], "headline-lg": [ "18px", { "lineHeight": "24px", "letterSpacing": "-0.015em", "fontWeight": "600" } ] } } } };</script>
<?php foreach (($styles ?? []) as $href): ?>
<link href="<?= e($href) ?>" rel="stylesheet"/>
<?php endforeach; ?>
<link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet"/>
</head>
<body class="bg-surface font-body-md text-body-md text-on-surface antialiased">

<!-- TOP HEADER -->
<header class="fixed top-0 left-0 right-0 h-14 bg-surface-container-lowest border-b border-outline-variant/30 z-50 flex items-center justify-between px-space-lg select-none">
  <div class="flex items-center gap-space-lg">
    <a class="flex items-center gap-space-sm" href="<?= e(url('dashboard')) ?>">
      <div class="w-8 h-8 rounded-lg bg-primary-container flex items-center justify-center">
        <span class="material-symbols-outlined text-primary-fixed text-[18px]">precision_manufacturing</span>
      </div>
      <span class="font-headline-md text-headline-md text-on-surface font-bold tracking-tight"><?= e(APP_NAME) ?></span>
    </a>
    <div class="h-5 w-px bg-outline-variant/40 mx-space-xs"></div>
    <div class="flex items-center gap-space-xs px-space-sm py-1 rounded bg-surface-container-low border border-outline-variant/30" title="Newest session; add ?session=<id> to the URL to pin another">
      <span class="material-symbols-outlined text-[16px] text-on-surface-variant">alt_route</span>
      <span class="font-label-mono-sm text-label-mono-sm text-on-surface font-medium" data-fragment="session"><?= partial('chrome_session', ['snap' => $snap ?? null]) ?></span>
    </div>
  </div>
  <div class="flex items-center gap-space-md">
    <div data-fragment="pill"><?= partial('chrome_pill', ['snap' => $snap ?? null]) ?></div>
    <button class="w-8 h-8 rounded flex items-center justify-center hover:bg-surface-container-high hover:text-on-surface text-on-surface-variant transition-colors">
      <span class="material-symbols-outlined text-[20px]">light_mode</span>
    </button>
    <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center">
      <span class="material-symbols-outlined text-on-primary text-[18px]">person</span>
    </div>
  </div>
</header>

<!-- LEFT SIDEBAR -->
<aside class="fixed left-0 top-14 bottom-8 w-60 bg-surface-container-lowest border-r border-outline-variant/30 z-40 overflow-y-auto py-space-md">
  <nav class="flex flex-col gap-space-md">
    <?php foreach ($navigation as $section => $items): ?>
    <div class="flex flex-col">
      <div class="px-space-lg py-1 font-caption text-caption text-outline uppercase tracking-wider"><?= e($section) ?></div>
      <div class="flex flex-col">
        <?php foreach ($items as $item): ?>
        <a class="<?= navClass($item['key'], $activePage ?? '') ?>" href="<?= e(navHref($item)) ?>"<?= ($item['key'] === ($activePage ?? '')) ? ' aria-current="page"' : '' ?>>
          <span class="material-symbols-outlined text-[18px]"><?= e($item['icon']) ?></span><?= e($item['label']) ?>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </nav>
</aside>

<!-- MAIN CONTENT WRAPPER -->
<div class="pl-60 min-h-screen flex flex-col">
  <main class="flex-1 pt-14 pb-8 w-full">
    <?= $content ?>
  </main>
</div>

<!-- FOOTER -->
<footer class="fixed bottom-0 left-0 right-0 h-8 bg-surface-container-low border-t border-outline-variant/30 z-50 flex items-center justify-between px-space-lg select-none">
  <div class="flex items-center gap-space-md font-label-mono-sm text-label-mono-sm text-on-surface-variant">
    <span class="flex items-center gap-space-md" data-fragment="footer"><?= partial('chrome_footer', ['snap' => $snap ?? null]) ?></span>
  </div>
  <div class="flex items-center gap-space-sm font-label-mono-sm text-label-mono-sm text-outline">
    <span>data via server · polled every 1 s</span>
  </div>
</footer>

<?php if (!empty($live)): ?>
<script>window.RH_LIVE = <?= json_encode($live, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= e(asset('js/live.js')) ?>"></script>
<?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach (($scripts ?? []) as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>

<?php
// Overview. Rendered completely by PHP; every [data-fragment] is re-rendered by /api/overview
// once a second and swapped in by public/js/live.js. Only the route mini-map is drawn in the browser.
$card = 'bg-[#FFFFFF] rounded-lg shadow-sm border border-[#E1E5EA]';
?>
<div class="flex flex-col w-full font-body-md text-body-md text-[#111827] bg-[#F4F6F8] p-6 gap-6 antialiased">
<!-- PAGE HEADER -->
<header class="flex items-center justify-between h-[72px] shrink-0">
  <div class="flex flex-col justify-center">
    <span class="font-caption text-caption text-[#6B7280] mb-1">Monitor / Overview</span>
    <h1 class="font-headline-xl text-headline-xl font-semibold text-[#111827] tracking-tight">Overview</h1>
  </div>
  <!-- Chart window: plain links, PHP draws the charts for the chosen window -->
  <nav class="inline-flex items-center p-1 rounded-lg bg-[#E5E7EB] text-body-sm" aria-label="Chart window">
    <?php foreach (Overview::WINDOWS as $sec => $label):
      $on = $sec === $ov['window'];
      $q = array_filter(['window' => $sec ?: 'session', 'session' => $pinned]); ?>
    <a class="px-3.5 py-1.5 rounded-md transition-all <?= $on ? 'font-headline-sm text-headline-sm bg-[#FFFFFF] text-[#111827] shadow-sm' : 'font-body-sm text-body-sm text-[#4B5563] hover:text-[#111827]' ?>"
       href="<?= e(url('dashboard') . '?' . http_build_query($q)) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
</header>

<!-- ROW 1: KPI TILES -->
<section class="grid grid-cols-5 gap-6" data-fragment="kpis"><?= partial('ov_kpis', ['ov' => $ov]) ?></section>

<!-- ROW 2: ROUTE + SURFACE NOW -->
<section class="grid grid-cols-12 gap-6 h-[360px]">
  <div class="col-span-8 <?= $card ?> flex flex-col overflow-hidden">
    <div class="px-5 py-3 flex justify-between items-center border-b border-[#E1E5EA]">
      <h2 class="font-headline-md text-headline-md font-semibold text-[#111827]">Route</h2>
      <div class="flex items-center gap-3">
        <?php foreach (['dry', 'wet', 'salted', 'ice', 'snow'] as $k): $s = surface($k); ?>
        <div class="flex items-center gap-1.5">
          <span class="w-2 h-2 rounded-full" style="background: <?= $s['color'] ?>"></span>
          <span class="font-body-sm text-body-sm text-[#4B5563]"><?= $s['label'] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="flex-1 w-full bg-[#E9ECEF] relative">
      <div class="absolute inset-0 z-0" id="ov-route"></div>
    </div>
  </div>
  <div class="col-span-4 <?= $card ?> flex flex-col">
    <div class="px-5 py-3 border-b border-[#E1E5EA]"><h2 class="font-headline-md text-headline-md font-semibold text-[#111827]">Surface now</h2></div>
    <div class="p-5 flex flex-col justify-between flex-1 gap-4" data-fragment="now"><?= partial('ov_now', ['ov' => $ov]) ?></div>
  </div>
</section>

<!-- ROW 3: SURFACE OVER TIME (last 4 min) -->
<section class="h-[88px] <?= $card ?> p-4 flex flex-col justify-center">
  <div class="flex items-center justify-between mb-1">
    <span class="font-headline-sm text-headline-sm font-medium text-[#374151]">Surface over time</span>
    <div class="flex items-center gap-3">
      <span class="font-label-mono-sm text-label-mono-sm text-[#6B7280]">4 min window</span>
      <span class="font-label-mono-sm text-[10px] px-1.5 py-0.5 bg-[#111827] text-white rounded font-medium">Now</span>
    </div>
  </div>
  <div class="w-full rounded-full overflow-hidden relative bg-[#E5E7EB]" style="height: 24px;" data-fragment="timeline"><?= partial('timeline', ['blocks' => $ov['timeline']]) ?></div>
  <div class="flex justify-between font-label-mono-sm text-caption text-[#6B7280] mt-1.5 px-0.5">
    <span>-04:00</span><span>-03:30</span><span>-03:00</span><span>-02:30</span><span>-02:00</span><span>-01:30</span><span>-01:00</span><span>-00:30</span><span class="font-semibold text-[#111827]">Now</span>
  </div>
</section>

<!-- ROW 4: CHARTS (SVG drawn by PHP; hover a chart for values) -->
<section class="grid grid-cols-4 gap-6" data-fragment="charts"><?= partial('ov_charts', ['ov' => $ov]) ?></section>

<!-- ROW 5: HAZARD EVENTS + CAMERA -->
<section class="grid grid-cols-12 gap-6 h-[300px]">
  <div class="col-span-6 h-[300px] <?= $card ?> p-4 flex flex-col">
    <h2 class="font-headline-md text-headline-md font-semibold text-[#111827] mb-1">Recent hazard events</h2>
    <div class="flex flex-col divide-y divide-[#F1F3F5] flex-1" data-fragment="events"><?= partial('ov_events', ['ov' => $ov]) ?></div>
  </div>
  <div class="col-span-6 h-[300px] <?= $card ?> p-4 flex flex-col">
    <h2 class="font-headline-md text-headline-md font-semibold text-[#111827] mb-2">Camera</h2>
    <div data-fragment="camera"><?= partial('camera', ['frame' => $ov['frame']]) ?></div>
  </div>
</section>
</div>

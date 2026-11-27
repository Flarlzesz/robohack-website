<div class="flex overflow-hidden" style="height: calc(100vh - 56px - 32px);">

  <!-- FULL BLEED MAP AREA with floating overlays -->
  <div id="lm-area" class="flex-1 relative overflow-hidden bg-[#E9ECEF]">
    <!-- Leaflet map (livemap.js); the panels below float on top of it -->
    <div id="lm-map" class="absolute inset-0 z-0"></div>

    <!-- 1. POSITION CHIP (top-center) -->
    <div class="absolute top-4 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2 px-3 py-1.5 bg-surface-container-lowest border border-outline-variant/30 rounded-full shadow-sm font-label-mono-sm text-label-mono-sm text-on-surface">
      <span class="relative flex h-2 w-2">
        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-on-tertiary-container opacity-75"></span>
        <span class="relative inline-flex rounded-full h-2 w-2 bg-on-tertiary-container"></span>
      </span>
      <span class="flex items-center gap-2" data-fragment="chip"><?= partial('lm_chip', ['r' => $last, 'lastFix' => $lastFix]) ?></span>
    </div>

    <!-- 2. LAYERS PANEL (top-left) -->
    <div class="absolute top-4 left-4 z-20 w-[280px] bg-surface-container-lowest border border-outline-variant/30 rounded-lg shadow-sm p-4 flex flex-col gap-3.5 transition-all duration-300" id="layers-panel">
      <!-- Header with title and collapse chevron -->
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-[18px] text-on-surface-variant">layers</span>
          <h3 class="font-headline-md text-headline-md text-on-surface">Layers</h3>
        </div>
        <button aria-expanded="true" class="w-6 h-6 rounded flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-transform duration-200 cursor-pointer" id="layers-collapse-btn" title="Collapse layers">
          <span class="material-symbols-outlined text-[18px] transition-transform duration-200" id="layers-chevron-icon">expand_less</span>
        </button>
      </div>
      <!-- Collapsible Panel Body -->
      <div class="flex flex-col gap-3.5 overflow-hidden transition-all duration-200 ease-in-out" id="layers-content">
        <!-- Three toggle rows -->
        <div class="space-y-2.5 pt-0.5">
          <!-- Route toggle -->
          <div class="flex items-center justify-between py-0.5 font-body-sm text-body-sm text-on-surface cursor-pointer group" onclick="toggleSwitch('toggle-route')">
            <span class="font-medium group-hover:text-on-surface transition-colors">Route</span>
            <button aria-checked="true" class="w-8 h-[18px] bg-secondary rounded-full relative cursor-pointer flex items-center px-0.5 shadow-inner transition-colors duration-200 ease-in-out focus:outline-none" data-active="true" id="toggle-route" role="switch">
              <span class="w-3.5 h-3.5 bg-white rounded-full shadow-sm transform translate-x-3.5 transition-transform duration-200 ease-in-out pointer-events-none"></span>
            </button>
          </div>
          <!-- Hazard segments toggle -->
          <div class="flex items-center justify-between py-0.5 font-body-sm text-body-sm text-on-surface cursor-pointer group" onclick="toggleSwitch('toggle-hazards')">
            <span class="font-medium group-hover:text-on-surface transition-colors">Hazard segments</span>
            <button aria-checked="true" class="w-8 h-[18px] bg-secondary rounded-full relative cursor-pointer flex items-center px-0.5 shadow-inner transition-colors duration-200 ease-in-out focus:outline-none" data-active="true" id="toggle-hazards" role="switch">
              <span class="w-3.5 h-3.5 bg-white rounded-full shadow-sm transform translate-x-3.5 transition-transform duration-200 ease-in-out pointer-events-none"></span>
            </button>
          </div>
          <!-- GNSS dropouts toggle -->
          <div class="flex items-center justify-between py-0.5 font-body-sm text-body-sm text-on-surface cursor-pointer group" onclick="toggleSwitch('toggle-gnss')">
            <span class="font-medium group-hover:text-on-surface transition-colors">GNSS dropouts</span>
            <button aria-checked="false" class="w-8 h-[18px] bg-outline-variant rounded-full relative cursor-pointer flex items-center px-0.5 shadow-inner transition-colors duration-200 ease-in-out focus:outline-none" data-active="false" id="toggle-gnss" role="switch">
              <span class="w-3.5 h-3.5 bg-white rounded-full shadow-sm transform translate-x-0 transition-transform duration-200 ease-in-out pointer-events-none"></span>
            </button>
          </div>
        </div>
        <!-- Divider -->
        <hr class="border-outline-variant/30"/>
        <!-- Surfaces Heading & Checkboxes -->
        <div class="space-y-2.5">
          <div class="flex items-center justify-between">
            <span class="font-caption text-caption text-outline uppercase tracking-wider block">Surfaces</span>
            <button class="font-caption text-caption text-secondary hover:text-on-secondary-fixed-variant transition cursor-pointer" id="toggle-all-surfaces-btn" onclick="toggleAllSurfaces()" type="button">Clear All</button>
          </div>
          <div class="space-y-2">
            <!-- Dry -->
            <label class="surface-row flex items-center justify-between cursor-pointer font-body-sm text-body-sm text-on-surface select-none py-0.5 px-1 rounded hover:bg-surface-container-low transition-colors">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#6B7280]"></span>
                <span class="material-symbols-outlined text-[14px] text-[#6B7280]">wb_sunny</span>
                <span class="font-medium">Dry</span>
              </div>
              <input checked="" class="surface-checkbox w-4 h-4 rounded border-outline-variant text-secondary focus:ring-0 accent-secondary cursor-pointer transition-transform active:scale-95" type="checkbox"/>
            </label>
            <!-- Wet -->
            <label class="surface-row flex items-center justify-between cursor-pointer font-body-sm text-body-sm text-on-surface select-none py-0.5 px-1 rounded hover:bg-surface-container-low transition-colors">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#2563EB]"></span>
                <span class="material-symbols-outlined text-[14px] text-[#2563EB]">water_drop</span>
                <span class="font-medium">Wet</span>
              </div>
              <input checked="" class="surface-checkbox w-4 h-4 rounded border-outline-variant text-secondary focus:ring-0 accent-secondary cursor-pointer transition-transform active:scale-95" type="checkbox"/>
            </label>
            <!-- Salted -->
            <label class="surface-row flex items-center justify-between cursor-pointer font-body-sm text-body-sm text-on-surface select-none py-0.5 px-1 rounded hover:bg-surface-container-low transition-colors">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#0F9D8A]"></span>
                <span class="material-symbols-outlined text-[14px] text-[#0F9D8A]">grain</span>
                <span class="font-medium">Salted</span>
              </div>
              <input checked="" class="surface-checkbox w-4 h-4 rounded border-outline-variant text-secondary focus:ring-0 accent-secondary cursor-pointer transition-transform active:scale-95" type="checkbox"/>
            </label>
            <!-- Ice -->
            <label class="surface-row flex items-center justify-between cursor-pointer font-body-sm text-body-sm text-on-surface select-none py-0.5 px-1 rounded hover:bg-surface-container-low transition-colors">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#38BDF8]"></span>
                <span class="material-symbols-outlined text-[14px] text-[#38BDF8]">ac_unit</span>
                <span class="font-medium">Ice</span>
              </div>
              <input checked="" class="surface-checkbox w-4 h-4 rounded border-outline-variant text-secondary focus:ring-0 accent-secondary cursor-pointer transition-transform active:scale-95" type="checkbox"/>
            </label>
            <!-- Snow -->
            <label class="surface-row flex items-center justify-between cursor-pointer font-body-sm text-body-sm text-on-surface select-none py-0.5 px-1 rounded hover:bg-surface-container-low transition-colors">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#7C5CFF]"></span>
                <span class="material-symbols-outlined text-[14px] text-[#7C5CFF]">weather_snowy</span>
                <span class="font-medium">Snow</span>
              </div>
              <input checked="" class="surface-checkbox w-4 h-4 rounded border-outline-variant text-secondary focus:ring-0 accent-secondary cursor-pointer transition-transform active:scale-95" type="checkbox"/>
            </label>
          </div>
        </div>
        <!-- Divider -->
        <hr class="border-outline-variant/30"/>
        <!-- Simulation (Gazebo results uploaded by bridge/import_sim.py) -->
        <div class="space-y-2.5">
          <div class="flex items-center justify-between">
            <span class="font-caption text-caption text-outline uppercase tracking-wider block">Simulation</span>
            <button class="font-caption text-caption text-secondary hover:text-on-secondary-fixed-variant transition cursor-pointer" id="sim-show" type="button">Show on map</button>
          </div>
          <div class="space-y-0.5" data-fragment="sim"><?= partial('sim_status', ['sim' => $sim]) ?></div>
          <div class="flex items-center justify-between py-0.5 font-body-sm text-body-sm text-on-surface cursor-pointer group" onclick="toggleSwitch('toggle-sim')">
            <span class="font-medium group-hover:text-on-surface transition-colors">Risk points</span>
            <button aria-checked="true" class="w-8 h-[18px] bg-secondary rounded-full relative cursor-pointer flex items-center px-0.5 shadow-inner transition-colors duration-200 ease-in-out focus:outline-none" data-active="true" id="toggle-sim" role="switch">
              <span class="w-3.5 h-3.5 bg-white rounded-full shadow-sm transform translate-x-3.5 transition-transform duration-200 ease-in-out pointer-events-none"></span>
            </button>
          </div>
          <div class="flex items-center justify-between py-0.5 font-body-sm text-body-sm text-on-surface cursor-pointer group" onclick="toggleSwitch('toggle-sim-tiles')">
            <span class="font-medium group-hover:text-on-surface transition-colors">Simulated surfaces</span>
            <button aria-checked="true" class="w-8 h-[18px] bg-secondary rounded-full relative cursor-pointer flex items-center px-0.5 shadow-inner transition-colors duration-200 ease-in-out focus:outline-none" data-active="true" id="toggle-sim-tiles" role="switch">
              <span class="w-3.5 h-3.5 bg-white rounded-full shadow-sm transform translate-x-3.5 transition-transform duration-200 ease-in-out pointer-events-none"></span>
            </button>
          </div>
          <div class="flex flex-wrap items-center gap-x-3 gap-y-1 font-body-sm text-body-sm text-on-surface-variant">
            <?php foreach (RISK_LEVELS as $lvl): ?>
            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full" style="background:<?= $lvl['color'] ?>"></span><?= e($lvl['label']) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- 3. MAP CONTROLS (top-right) -->
    <div class="absolute top-4 right-4 z-20 w-[44px] bg-surface-container-lowest border border-outline-variant/30 rounded-lg shadow-sm flex flex-col overflow-hidden divide-y divide-outline-variant/20">
      <!-- Zoom in -->
      <button class="w-[44px] h-[44px] flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low transition" id="lm-zoom-in" title="Zoom in">
        <span class="material-symbols-outlined text-[20px]">add</span>
      </button>
      <!-- Zoom out -->
      <button class="w-[44px] h-[44px] flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low transition" id="lm-zoom-out" title="Zoom out">
        <span class="material-symbols-outlined text-[20px]">remove</span>
      </button>
      <!-- Recenter -->
      <button class="w-[44px] h-[44px] flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low transition" id="lm-recenter" title="Recenter on current position">
        <span class="material-symbols-outlined text-[20px]">my_location</span>
      </button>
      <!-- Fullscreen -->
      <button class="w-[44px] h-[44px] flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low transition" id="lm-fullscreen" title="Fullscreen map">
        <span class="material-symbols-outlined text-[20px]">fullscreen</span>
      </button>
    </div>

    <!-- 4. LEGEND (bottom-left, above timeline) -->
    <div class="absolute bottom-[128px] left-4 z-20 flex items-center gap-2 px-3 py-1.5 bg-surface-container-lowest border border-outline-variant/30 rounded-lg shadow-sm">
      <div class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface">
        <span class="w-2.5 h-2.5 rounded-full bg-[#6B7280]"></span>
        <span class="font-medium">Dry</span>
      </div>
      <span class="text-outline-variant/50">|</span>
      <div class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface">
        <span class="w-2.5 h-2.5 rounded-full bg-[#2563EB]"></span>
        <span class="font-medium">Wet</span>
      </div>
      <span class="text-outline-variant/50">|</span>
      <div class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface">
        <span class="w-2.5 h-2.5 rounded-full bg-[#0F9D8A]"></span>
        <span class="font-medium">Salted</span>
      </div>
      <span class="text-outline-variant/50">|</span>
      <div class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface">
        <span class="w-2.5 h-2.5 rounded-full bg-[#38BDF8]"></span>
        <span class="font-medium">Ice</span>
      </div>
      <span class="text-outline-variant/50">|</span>
      <div class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface">
        <span class="w-2.5 h-2.5 rounded-full bg-[#7C5CFF]"></span>
        <span class="font-medium">Snow</span>
      </div>
    </div>

    <!-- 5. TIMELINE PANEL (bottom, full width minus margins) -->
    <div class="absolute bottom-4 left-4 right-4 z-20 h-[96px] bg-surface-container-lowest border border-outline-variant/30 rounded-lg shadow-sm px-4 py-2.5 flex flex-col justify-between">
      <!-- Top row -->
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <span class="font-caption text-caption text-outline uppercase tracking-wider">Surface timeline</span>
          <span class="font-label-mono-md text-label-mono-md font-bold text-on-surface" data-fragment="clock"><?= $last ? fmt_time($last['ts']) : '--:--:--' ?></span>
          <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-tertiary-fixed/30 border border-tertiary-fixed-dim/50 font-label-mono-sm text-label-mono-sm text-on-tertiary-fixed font-semibold">
            <span class="w-1.5 h-1.5 rounded-full bg-on-tertiary-container animate-pulse"></span>
            <span>Live</span>
          </div>
        </div>
        <div></div>
      </div>
      <!-- Scrubber -->
      <div class="relative w-full pt-3">
        <!-- Tooltip above handle -->
        <div class="absolute right-0 top-[-6px] -translate-x-1/2 px-1.5 py-0.5 rounded bg-on-surface text-inverse-on-surface font-label-mono-sm text-label-mono-sm font-medium shadow pointer-events-none z-10" data-fragment="clock"><?= $last ? fmt_time($last['ts']) : '--:--:--' ?></div>
        <!-- Bar -->
        <div class="w-full h-[24px] rounded-full overflow-hidden shadow-inner relative bg-[#E5E7EB]" data-fragment="timeline"><?= partial('timeline', ['blocks' => $timeline]) ?></div>
        <!-- Time axis -->
        <div class="w-full flex justify-between font-label-mono-sm text-caption text-outline pt-1 px-1">
          <span>-04:00</span>
          <span>-03:30</span>
          <span>-03:00</span>
          <span>-02:30</span>
          <span>-02:00</span>
          <span>-01:30</span>
          <span>-01:00</span>
          <span>-00:30</span>
          <span class="font-bold text-on-surface">Now</span>
        </div>
      </div>
    </div>

  </div><!-- end map area -->

  <!-- RIGHT DETAIL PANEL -->
  <div class="w-[320px] bg-surface-container-lowest border-l border-outline-variant/30 flex flex-col overflow-y-auto shrink-0">

    <!-- Detail of the latest (or clicked) record, rendered by PHP -->
    <div data-fragment="detail"><?= partial('lm_detail', ['r' => $last, 'label' => 'Latest point']) ?></div>

    <!-- Camera Thumbnail -->
    <div class="px-4 pb-4 flex flex-col gap-2 shrink-0">
      <div class="font-headline-sm text-headline-sm text-on-surface mb-1">Camera</div>
      <div data-fragment="camera"><?= partial('camera', ['frame' => $snap['frame'], 'compact' => true]) ?></div>
    </div>

  </div><!-- end right panel -->

</div><!-- end flex container -->

<script>
  function toggleSwitch(id, event) {
    if (event) event.stopPropagation();
    const btn = document.getElementById(id);
    if (!btn) return;
    const isCurrentlyActive = btn.getAttribute('data-active') === 'true';
    const newState = !isCurrentlyActive;
    
    btn.setAttribute('data-active', newState ? 'true' : 'false');
    btn.setAttribute('aria-checked', newState ? 'true' : 'false');
    
    const knob = btn.querySelector('span');
    if (newState) {
      btn.classList.remove('bg-outline-variant');
      btn.classList.add('bg-secondary');
      knob.classList.remove('translate-x-0');
      knob.classList.add('translate-x-3.5');
    } else {
      btn.classList.remove('bg-secondary');
      btn.classList.add('bg-outline-variant');
      knob.classList.remove('translate-x-3.5');
      knob.classList.add('translate-x-0');
    }
    document.dispatchEvent(new CustomEvent('livemap:toggle', { detail: { id: id, active: newState } }));
  }

  // Checkbox interactions
  const surfaceCheckboxes = document.querySelectorAll('.surface-checkbox');
  const toggleAllBtn = document.getElementById('toggle-all-surfaces-btn');

  function updateSelectAllButtonState() {
    const checkedCount = Array.from(surfaceCheckboxes).filter(cb => cb.checked).length;
    if (checkedCount === 0) {
      toggleAllBtn.textContent = 'Select All';
    } else {
      toggleAllBtn.textContent = 'Clear All';
    }
  }

  surfaceCheckboxes.forEach(cb => {
    cb.addEventListener('change', updateSelectAllButtonState);
  });

  function toggleAllSurfaces() {
    const checkedCount = Array.from(surfaceCheckboxes).filter(cb => cb.checked).length;
    const shouldCheck = checkedCount === 0;
    surfaceCheckboxes.forEach(cb => {
      cb.checked = shouldCheck;
      cb.dispatchEvent(new Event('change'));
    });
    updateSelectAllButtonState();
  }

  // Collapsible Layers Panel Behavior
  const collapseBtn = document.getElementById('layers-collapse-btn');
  const chevronIcon = document.getElementById('layers-chevron-icon');
  const layersContent = document.getElementById('layers-content');
  let isPanelCollapsed = false;

  collapseBtn.addEventListener('click', () => {
    isPanelCollapsed = !isPanelCollapsed;
    collapseBtn.setAttribute('aria-expanded', isPanelCollapsed ? 'false' : 'true');
    collapseBtn.title = isPanelCollapsed ? 'Expand layers' : 'Collapse layers';

    if (isPanelCollapsed) {
      chevronIcon.textContent = 'expand_more';
      layersContent.style.maxHeight = '0px';
      layersContent.style.opacity = '0';
      layersContent.style.pointerEvents = 'none';
    } else {
      chevronIcon.textContent = 'expand_less';
      layersContent.style.maxHeight = 'calc(100vh - 370px)';
      layersContent.style.opacity = '1';
      layersContent.style.pointerEvents = 'auto';
    }
  });

  // Set initial max-height for smooth transition
  layersContent.style.maxHeight = 'calc(100vh - 370px)';
  layersContent.style.opacity = '1';
  layersContent.style.overflowY = 'auto';
</script>

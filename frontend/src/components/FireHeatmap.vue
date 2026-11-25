<template>
  <section class="heatmap" :class="{ 'admin-heatmap': admin, 'compact-ui': compactLayout, 'reduce-motion-ui': reducedMotion }" :aria-label="t('title')">
    <header class="heat-card hero">
      <div class="heading">
        <span class="hero-icon"><MapPinned :size="23" /></span>
        <div class="heading-copy">
          <span class="eyebrow">{{ t('eyebrow') }}</span>
          <h2>{{ t('title') }}</h2>
          <p>{{ t('help') }}</p>
        </div>
      </div>
      <span class="scope-label"><ShieldCheck :size="16" />{{ scopeLabel }}</span>
    </header>

    <div class="heat-card toolbar">
      <label class="period-field">
        <span><CalendarDays :size="15" />{{ t('period') }}</span>
        <select v-model.number="days">
          <option v-for="period in [30, 90, 365]" :key="period" :value="period">{{ t('days', { count: period }) }}</option>
        </select>
      </label>
      <div class="toolbar-meta">
        <span v-if="position && radius && !admin" class="meta-line"><Navigation :size="15" />{{ t('radius', { count: radius }) }}</span>
        <span v-if="dateRange" class="meta-line"><CalendarDays :size="15" />{{ dateRange }}</span>
      </div>
      <button class="primary-btn" type="button" :disabled="loading" @click="load">
        <LoaderCircle v-if="loading" :size="16" class="spinning" />
        <RefreshCw v-else :size="16" />
        {{ loading ? t('loadingShort') : t('refresh') }}
      </button>
    </div>

    <div v-if="error" class="heat-card error-box" role="alert">
      <CircleAlert :size="22" />
      <div><strong>{{ t('error') }}</strong><p>{{ t('errorHelp') }}</p></div>
      <button class="secondary-btn" type="button" @click="load"><RefreshCw :size="15" />{{ t('common.retry') }}</button>
    </div>

    <div class="stats-grid" :aria-busy="loading" aria-live="polite">
      <article v-for="stat in stats" :key="stat.label" class="heat-card stat-card">
        <span class="stat-icon" aria-hidden="true"><component :is="stat.icon" :size="20" /></span>
        <span class="stat-label">
          <span class="stat-label-full">{{ t(stat.label) }}</span>
          <span class="stat-label-short">{{ t(stat.label + 'Short') }}</span>
        </span>
        <div v-if="loading" class="stat-skeleton" :aria-label="t('loading')" />
        <strong v-else class="stat-value">{{ stat.value == null ? '—' : number(stat.value) }}</strong>
        <small class="stat-help">{{ t(stat.help) }}</small>
      </article>
    </div>

    <div class="heat-grid">
      <article class="heat-card map-panel">
        <header class="panel-head">
          <div class="heading">
            <span class="section-icon"><Map :size="19" /></span>
            <div class="heading-copy"><span class="eyebrow">{{ t('mapEyebrow') }}</span><h3>{{ t('mapTitle') }}</h3><p>{{ t('mapHelp') }}</p></div>
          </div>
          <button class="secondary-btn fit-btn" type="button" :title="t('fit')" :disabled="loading" @click="fit"><LocateFixed :size="16" /><span>{{ t('fit') }}</span></button>
        </header>

        <div class="map-shell">
          <div ref="mapEl" class="heat-map" :aria-label="t('mapTitle')" />
          <div v-if="loading || error || (data && !cells.length)" class="map-overlay" role="status">
            <div class="map-message">
              <LoaderCircle v-if="loading" :size="25" class="spinning" />
              <CircleAlert v-else-if="error" :size="25" />
              <MapPin v-else :size="25" />
              <strong>{{ loading ? t('loading') : error ? t('error') : t('empty') }}</strong>
              <span v-if="!loading && !error">{{ t('emptyHelp') }}</span>
            </div>
          </div>
        </div>

        <div class="legend-row">
          <div class="legend-title"><Layers3 :size="15" />{{ t('frequency') }}</div>
          <div class="heat-legend"><span>{{ t('low') }}</span><i aria-hidden="true"></i><span>{{ t('high') }}</span></div>
        </div>
      </article>

      <article class="heat-card areas-panel">
        <header class="panel-head">
          <div class="heading">
            <span class="section-icon"><Flame :size="19" /></span>
            <div class="heading-copy"><span class="eyebrow">{{ t('ranking') }}</span><h3>{{ t('areasTitle') }}</h3><p>{{ t('areasHelp') }}</p></div>
          </div>
        </header>
        <div v-if="loading" class="area-empty" role="status"><LoaderCircle :size="22" class="spinning" />{{ t('loading') }}</div>
        <div v-else-if="!ranked.length" class="area-empty"><MapPin :size="25" /><strong>{{ error ? t('error') : t('noAreas') }}</strong></div>
        <ol v-else class="heat-areas">
          <li v-for="(cell, index) in ranked" :key="cell.lat + ':' + cell.lng">
            <button type="button" class="area-row" :aria-pressed="selectedCell === cellKey(cell)" @click="focus(cell)">
              <span class="area-rank">{{ index + 1 }}</span>
              <span class="area-copy">
                <strong>{{ t('area', { count: index + 1 }) }}</strong>
                <small><MapPin :size="12" />{{ cell.lat.toFixed(2) }}, {{ cell.lng.toFixed(2) }}</small>
                <span class="area-track" aria-hidden="true"><i :style="{ width: (100 * cell.count / ranked[0].count) + '%' }" /></span>
              </span>
              <span class="area-count"><strong>{{ number(cell.count) }}</strong><small>{{ t('fires') }}</small></span>
              <ChevronRight :size="16" class="row-chevron" />
            </button>
          </li>
        </ol>
      </article>
    </div>

    <aside class="heat-card heat-note"><Info :size="19" /><div><strong>{{ t('noteTitle') }}</strong><p>{{ t('note') }}</p></div></aside>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import api from '../services/api';
import { useI18n } from '../composables/useI18n';
import { useTheme } from '../composables/useTheme';
import { CalendarDays, ChevronRight, CircleAlert, Flame, Info, Layers3, LoaderCircle, LocateFixed, Map, MapPin, MapPinned, Navigation, RefreshCw, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
  admin: Boolean,
  position: { type: Object, default: null },
  radius: { type: Number, default: 0 },
});
const { compactLayout, reducedMotion } = useTheme();
const { t, locale } = useI18n({
  en: {
    title: 'Fire frequency heatmap', help: 'Explore the concentration of BFP-verified fires by verification date.',
    period: 'Period', days: 'Last {count} days', refresh: 'Refresh', loading: 'Loading fire history…',
    error: 'Fire history could not be loaded.', mapped: 'Fires on this map', total: 'Total in authorized area',
    unmapped: 'Without usable coordinates', empty: 'No mapped fires for this period and area.',
    low: 'Fewer fires', high: 'More fires', note: 'Approximate 1 km cells. Red intensity represents historical frequency, not severity, an active fire, or a prediction of future risk. Each fire is counted once.',
    eyebrow: 'Historical fire awareness', verified: 'Verified fires only', station: 'Assigned station', province: 'Provincial scope', authorized: 'Authorized scope',
    loadingShort: 'Updating', radius: 'Within {count} km (approx.)', errorHelp: 'Try refreshing to request the latest verified records.',
    totalShort: 'Total fires', mappedShort: 'Mapped fires', unmappedShort: 'Unmapped',
    mappedHelp: 'Within the selected area', totalHelp: 'All verified fires in scope', unmappedHelp: 'Excluded from the map',
    mapEyebrow: 'Geographic distribution', mapTitle: 'Fire incident concentration', mapHelp: 'Pan and zoom to explore historical fire frequency.',
    fit: 'Reset view', emptyHelp: 'Try a different date range or search radius.', frequency: 'Fire frequency',
    ranking: 'Location insights', areasTitle: 'Highest-count areas', areasHelp: 'Select an approximate area to focus the map.',
    noAreas: 'No mapped areas to rank', area: 'Area {count}', fires: 'fires', noteTitle: 'Understanding the heatmap',
  },
  fil: {
    title: 'Heatmap ng dalas ng sunog', help: 'Tingnan ang dami ng mga sunog na beripikado ng BFP ayon sa petsa ng beripikasyon.',
    period: 'Panahon', days: 'Huling {count} araw', refresh: 'I-refresh', loading: 'Naglo-load ng kasaysayan ng sunog…',
    error: 'Hindi ma-load ang kasaysayan ng sunog.', mapped: 'Mga sunog sa mapa', total: 'Kabuuan sa sakop na lugar',
    unmapped: 'Walang magagamit na koordinado', empty: 'Walang sunog na maipapakita sa napiling panahon at lugar.',
    low: 'Mas kaunti', high: 'Mas marami', note: 'Tinatayang 1 km na mga lugar. Ang tindi ng pula ay dalas ng nakaraang sunog, hindi kalubhaan, aktibong sunog o hula sa panganib. Isang beses lamang binibilang ang bawat sunog.',
    eyebrow: 'Kasaysayan ng mga sunog', verified: 'Beripikadong sunog lamang', station: 'Nakatalagang istasyon', province: 'Sakop ng lalawigan', authorized: 'Awtorisadong sakop',
    loadingShort: 'Ina-update', radius: 'Sa loob ng {count} km (tinataya)', errorHelp: 'I-refresh upang makuha ang pinakabagong beripikadong tala.',
    totalShort: 'Lahat ng sunog', mappedShort: 'Nasa mapa', unmappedShort: 'Wala sa mapa',
    mappedHelp: 'Sa napiling lugar', totalHelp: 'Lahat ng beripikadong sunog sa sakop', unmappedHelp: 'Hindi kasama sa mapa',
    mapEyebrow: 'Heograpikong distribusyon', mapTitle: 'Konsentrasyon ng mga sunog', mapHelp: 'Igalaw at i-zoom ang mapa upang tingnan ang dalas ng sunog.',
    fit: 'Ibalik ang mapa', emptyHelp: 'Subukan ang ibang panahon o radius.', frequency: 'Dalas ng sunog',
    ranking: 'Pagsusuri ng lokasyon', areasTitle: 'Mga lugar na may pinakamaraming sunog', areasHelp: 'Pumili ng tinatayang lugar upang ituon ang mapa.',
    noAreas: 'Walang lugar na mairaranggo', area: 'Lugar {count}', fires: 'sunog', noteTitle: 'Pag-unawa sa heatmap',
  },
});
const days = ref(90);
const data = ref(null);
const error = ref(false);
const loading = ref(false);
const mapEl = ref(null);
const selectedCell = ref(null);
let map, canvas, observer, request, focusLayer, themeObserver;
let generation = 0;
const cells = computed(() => (data.value?.cells || []).filter(cell => {
  if (!props.position || !props.radius) return true;
  return L.latLng(props.position.lat, props.position.lng).distanceTo([cell.lat, cell.lng]) <= props.radius * 1000;
}));
const visibleCount = computed(() => cells.value.reduce((n, cell) => n + cell.count, 0));
const ranked = computed(() => [...cells.value].sort((a,b) => b.count - a.count || a.lat - b.lat || a.lng - b.lng).slice(0,10));
const scopeLabel = computed(() => t(!props.admin ? 'verified' : data.value?.scope === 'station' ? 'station' : data.value?.scope === 'province' ? 'province' : 'authorized'));
const stats = computed(() => [
  { icon: Flame, label: 'total', help: 'totalHelp', value: data.value?.total },
  { icon: MapPinned, label: 'mapped', help: 'mappedHelp', value: data.value ? visibleCount.value : null },
  { icon: MapPin, label: 'unmapped', help: 'unmappedHelp', value: data.value?.unmapped },
]);
const number = value => new Intl.NumberFormat(locale.value).format(value);
const dateRange = computed(() => {
  if (!data.value?.from || !data.value?.to) return '';
  const fmt = new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeZone: 'Asia/Manila' });
  return fmt.format(new Date(data.value.from)) + ' – ' + fmt.format(new Date(data.value.to));
});
const cellKey = cell => cell.lat + ':' + cell.lng;

function draw() {
  if (!map || !canvas) return;
  const size = map.getSize();
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  const origin = map.containerPointToLayerPoint([0, 0]);
  L.DomUtil.setPosition(canvas, origin);
  canvas.width = Math.max(1, Math.round(size.x * dpr));
  canvas.height = Math.max(1, Math.round(size.y * dpr));
  canvas.style.width = size.x + 'px';
  canvas.style.height = size.y + 'px';
  const ctx = canvas.getContext('2d');
  if (!ctx) return;
  ctx.scale(dpr, dpr);
  // Use a fixed geographic radius and saturating count scale, not severity.
  for (const cell of cells.value) {
    const p = map.latLngToContainerPoint([cell.lat, cell.lng]);
    const edge = map.latLngToContainerPoint([cell.lat + 0.009, cell.lng]);
    const radius = Math.max(4, Math.abs(edge.y - p.y));
    if (p.x + radius < 0 || p.y + radius < 0 || p.x - radius > size.x || p.y - radius > size.y) continue;
    const alpha = Math.min(.9, .25 + .12 * Math.log2(cell.count + 1));
    const dark = document.documentElement.dataset.theme === 'dark';
    const core = dark ? '248,113,113' : '185,28,28';
    const red = dark ? '239,68,68' : '220,38,38';
    const gradient = ctx.createRadialGradient(p.x,p.y,0,p.x,p.y,radius);
    gradient.addColorStop(0, 'rgba(' + core + ',' + alpha + ')');
    gradient.addColorStop(.45, 'rgba(' + red + ',' + alpha * .65 + ')');
    gradient.addColorStop(1, 'rgba(' + red + ',0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(p.x-radius,p.y-radius,radius*2,radius*2);
  }
}
function fit() {
  if (!map) return;
  selectedCell.value = null;
  focusLayer?.clearLayers();
  if (props.position && props.radius) {
    map.fitBounds(L.latLng(props.position.lat, props.position.lng).toBounds(props.radius * 2000), { maxZoom: 14 });
  } else if (cells.value.length) {
    map.fitBounds(L.latLngBounds(cells.value.map(c => [c.lat,c.lng])), { padding: [35,35], maxZoom: 13 });
  } else {
    map.setView([13.3233,121.3028], 10, { animate: false });
  }
  draw();
}
function focus(cell) {
  if (!map) return;
  selectedCell.value = cellKey(cell);
  focusLayer?.clearLayers();
  L.circle([cell.lat, cell.lng], { radius: 550, color: '#dc2626', weight: 2, fill: false, interactive: false }).addTo(focusLayer);
  map.setView([cell.lat, cell.lng], 13, { animate: !reducedMotion.value });
  draw();
}
async function load() {
  const id = ++generation;
  request?.abort();
  request = new AbortController();
  loading.value = true;
  error.value = false;
  data.value = null;
  selectedCell.value = null;
  focusLayer?.clearLayers();
  try {
    const result = await api.get(props.admin ? '/admin/fire-heatmap' : '/citizen/fire-heatmap', {
      params: { days: days.value }, signal: request.signal,
    });
    if (id === generation) { data.value = result.data; fit(); }
  } catch {
    if (id === generation) error.value = true;
  } finally {
    if (id === generation) loading.value = false;
  }
}
watch(days, load);
watch(cells, draw);
watch(() => [props.position, props.radius], fit);
onMounted(() => {
  map = L.map(mapEl.value, { scrollWheelZoom: false, zoomAnimation: false }).setView([13.3233,121.3028],10);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom:19, attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
  canvas = L.DomUtil.create('canvas', 'leaflet-layer', map.getPanes().overlayPane);
  canvas.style.pointerEvents = 'none';
  canvas.setAttribute('aria-hidden','true');
  focusLayer = L.layerGroup().addTo(map);
  themeObserver = new MutationObserver(draw);
  themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
  map.on('move zoom resize viewreset', draw);
  observer = new ResizeObserver(() => { map?.invalidateSize(); draw(); });
  observer.observe(mapEl.value);
  load();
});
onBeforeUnmount(() => { generation++; request?.abort(); observer?.disconnect(); themeObserver?.disconnect(); map?.remove(); map = null; canvas = null; });
</script>

<style scoped>
.heatmap { --heat-red:#dc2626; display:grid; gap:.65rem; min-width:0; margin-top:.9rem; color:var(--text-primary); font-size:var(--bfp-font-body); }
.admin-heatmap { margin-top:0; }
.heat-card { box-sizing:border-box; min-width:0; border:1px solid var(--border-light); border-radius:.82rem; background:var(--bg-secondary); box-shadow:var(--shadow-sm); }
.hero,.toolbar,.panel-head,.legend-row,.heading,.meta-line,.scope-label,.primary-btn,.secondary-btn { display:flex; align-items:center; gap:.55rem; }
.hero { padding:.85rem; justify-content:space-between; flex-wrap:wrap; }
.heading { min-width:0; gap:.65rem; }
.heading-copy { min-width:0; }
.hero-icon,.section-icon,.stat-icon { display:grid; place-items:center; flex-shrink:0; color:var(--heat-red); background:rgba(220,38,38,.08); border-radius:.7rem; }
.hero-icon { width:2.8rem; height:2.8rem; }
.section-icon,.stat-icon { width:2.35rem; height:2.35rem; }
.eyebrow { display:block; color:var(--heat-red); font-size:var(--bfp-font-small); font-weight:800; text-transform:uppercase; letter-spacing:.055em; }
h2,h3,p { margin:0; overflow-wrap:anywhere; }
h2 { margin-top:.12rem; font-size:var(--bfp-font-subtitle); line-height:1.25; }
h3 { margin-top:.08rem; font-size:var(--bfp-font-section); line-height:1.3; }
p { margin-top:.18rem; color:var(--text-secondary); font-size:var(--bfp-font-meta); line-height:1.45; }
.scope-label { flex-shrink:0; border:1px solid var(--border-light); background:var(--bg-primary); border-radius:.5rem; padding:.4rem .55rem; color:var(--text-secondary); font-size:var(--bfp-font-meta); font-weight:700; }
.scope-label svg { color:var(--heat-red); }
.toolbar { padding:.65rem .75rem; flex-wrap:wrap; }
.period-field { display:grid; gap:.3rem; min-width: min(100%, 10.5rem); }
.period-field > span,.meta-line { display:flex; gap:.3rem; align-items:center; color:var(--text-secondary); font-size:var(--bfp-font-meta); font-weight:700; }
.period-field select { box-sizing:border-box; min-height:2.35rem; width:100%; padding:.42rem .55rem; border:1px solid var(--border-light); border-radius:.5rem; background:var(--bg-primary); color:var(--text-primary); font:inherit; font-size:var(--bfp-font-label); }
.toolbar-meta { display:flex; flex:1; flex-wrap:wrap; align-items:center; gap:.55rem 1rem; }
.primary-btn,.secondary-btn { justify-content:center; min-height:2.35rem; box-sizing:border-box; padding:.45rem .65rem; border:1px solid var(--border-light); border-radius:.52rem; background:var(--bg-primary); color:var(--text-primary); font:inherit; font-size:var(--bfp-font-label); font-weight:750; white-space:nowrap; cursor:pointer; }
.primary-btn { align-self:flex-end; background:var(--heat-red); border-color:var(--heat-red); color:#fff; }
.secondary-btn:hover:not(:disabled),.area-row:hover { border-color:rgba(220,38,38,.4); color:var(--heat-red); }
button:disabled { opacity:.5; cursor:not-allowed; }
button:focus-visible,select:focus-visible { outline:2px solid var(--heat-red); outline-offset:2px; }
.error-box { display:flex; align-items:center; gap:.65rem; padding:.75rem; }
.error-box > svg { color:var(--heat-red); flex-shrink:0; }
.error-box > div { flex:1; min-width:0; }
.error-box strong { font-size:var(--bfp-font-label); }
.stats-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:.6rem; container:heatmap-stats / inline-size; }
.stat-card { display:grid; grid-template-columns:auto minmax(0,1fr); grid-template-areas:"icon label" "icon value" "icon help"; align-content:center; align-items:center; column-gap:.65rem; row-gap:.12rem; padding:.75rem; }
.stat-card .stat-icon { grid-area:icon; }
.stat-label,.stat-help { min-width:0; display:block; font-size:var(--bfp-font-meta); color:var(--text-secondary); overflow-wrap:anywhere; }
.stat-label { grid-area:label; font-weight:750; }
.stat-label-short { display:none; }
.stat-value { grid-area:value; min-width:0; font-size:var(--bfp-font-stat); line-height:1.18; font-variant-numeric:tabular-nums; overflow-wrap:anywhere; }
.stat-help { grid-area:help; }
.stat-card .stat-skeleton { grid-area:value; max-width:100%; }
.stat-skeleton { width:3rem; height:1.3rem; margin:.2rem 0; background:var(--bg-tertiary); border-radius:.3rem; }
.heat-grid { display:grid; grid-template-columns:minmax(0,1fr); gap:.65rem; align-items:start; }
.admin-heatmap .heat-grid { grid-template-columns:minmax(0,2fr) minmax(15rem,1fr); }
.map-panel,.areas-panel { padding:.85rem; }
.panel-head { justify-content:space-between; align-items:flex-start; margin-bottom:.7rem; }
.map-shell { position:relative; isolation:isolate; z-index:0; border:1px solid var(--border-light); border-radius:.7rem; overflow:hidden; background:var(--bg-primary); }
.heat-map { height:clamp(340px,53vh,580px); width:100%; background:var(--bg-primary); }
.map-overlay { position:absolute; inset:0; z-index:500; display:grid; place-items:center; padding:1rem; pointer-events:none; }
.map-message { display:grid; justify-items:center; gap:.35rem; max-width:22rem; padding:.8rem 1rem; border:1px solid var(--border-light); border-radius:.65rem; background:var(--bg-secondary); box-shadow:var(--shadow-sm); text-align:center; color:var(--text-primary); font-size:var(--bfp-font-label); }
.map-message svg { color:var(--heat-red); }
.map-message span { font-size:var(--bfp-font-meta); color:var(--text-secondary); }
.legend-row { flex-wrap:wrap; justify-content:space-between; margin-top:.65rem; }
.legend-title,.heat-legend { display:flex; align-items:center; gap:.4rem; font-size:var(--bfp-font-meta); color:var(--text-secondary); }
.legend-title { font-weight:750; }
.heat-legend i { display:block; width:clamp(3rem,12vw,7rem); height:.55rem; background:linear-gradient(90deg,rgba(220,38,38,.15),#dc2626); border-radius:.2rem; }
.heat-areas { display:grid; gap:.42rem; margin:0; padding:0; list-style:none; }
.heatmap:not(.admin-heatmap) .heat-areas { grid-template-columns:repeat(2,minmax(0,1fr)); }
.area-row { display:grid; grid-template-columns:auto minmax(0,1fr) auto auto; align-items:center; gap:.45rem; width:100%; min-width:0; padding:.55rem; border:1px solid var(--border-light); border-radius:.55rem; background:var(--bg-primary); color:var(--text-primary); font:inherit; text-align:left; cursor:pointer; }
.area-row[aria-pressed="true"] { border-color:var(--heat-red); background:rgba(220,38,38,.055); }
.area-rank { display:grid; place-items:center; width:1.65rem; height:1.65rem; border-radius:.45rem; background:rgba(220,38,38,.08); color:var(--heat-red); font-weight:800; font-size:var(--bfp-font-meta); }
.area-copy,.area-count { min-width:0; }
.area-copy strong,.area-count strong { display:block; font-size:var(--bfp-font-label); }
.area-copy small,.area-count small { display:flex; align-items:center; gap:.2rem; color:var(--text-secondary); font-size:var(--bfp-font-small); overflow-wrap:anywhere; }
.area-count { text-align:right; }
.area-count small { justify-content:flex-end; }
.area-track { display:block; margin-top:.4rem; height:.28rem; background:var(--bg-tertiary); border-radius:1rem; overflow:hidden; }
.area-track i { display:block; height:100%; background:var(--heat-red); border-radius:inherit; }
.row-chevron { color:var(--text-tertiary); }
.area-empty { display:grid; justify-items:center; align-content:center; gap:.45rem; min-height:10rem; padding:.8rem; border:1px dashed var(--border-light); border-radius:.65rem; color:var(--text-secondary); font-size:var(--bfp-font-meta); text-align:center; }
.heat-note { display:flex; align-items:flex-start; gap:.55rem; padding:.75rem; }
.heat-note > svg { flex-shrink:0; color:var(--heat-red); }
.heat-note strong { font-size:var(--bfp-font-label); }
.spinning { animation:spin .8s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }
.compact-ui { gap:.45rem; }
.compact-ui .heat-card { padding:.55rem; }
.reduce-motion-ui .spinning { animation:none; }
:global(html[data-theme="dark"] .heatmap .period-field select) { color-scheme:dark; }
/* Match IncidentMap.vue: filter only raster tiles, not the heat overlay. */
:global(html[data-theme="dark"] .heatmap .heat-map .leaflet-tile) { filter:brightness(0.72) invert(1) contrast(1.1) hue-rotate(180deg) saturate(0.65); }
:global(html[data-theme="dark"] .heatmap .heat-map .leaflet-control-zoom a),
:global(html[data-theme="dark"] .heatmap .heat-map .leaflet-control-attribution) { background:#1f2937; color:#d1d5db; }
:global(html[data-theme="dark"] .heatmap .heat-map .leaflet-control-zoom a) { border-color:#374151; }
:global(html[data-theme="dark"] .heatmap .heat-map .leaflet-control-attribution a) { color:#93c5fd; }
@media(max-width:1150px) { .admin-heatmap .heat-grid { grid-template-columns:minmax(0,1fr); } .admin-heatmap .heat-areas { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media(max-width:720px) { .heatmap:not(.admin-heatmap) .heat-areas,.admin-heatmap .heat-areas { grid-template-columns:minmax(0,1fr); } .toolbar-meta { flex-basis:100%; order:3; } .period-field { flex:1; } .heat-map { height:clamp(300px,48vh,430px); } .fit-btn span { display:none; } .fit-btn { min-width:2.35rem; } .hero,.map-panel,.areas-panel { padding:.7rem; } }
/* Keep all three statistics in one row, based on available space rather
   than viewport width (also works inside the desktop admin sidebar layout). */
@container heatmap-stats (max-width: 40rem) {
  .stat-card, .compact-ui .stat-card {
    position:relative;
    grid-template-columns:auto minmax(0,1fr);
    grid-template-areas:"icon value" "label label";
    align-content:start;
    column-gap:.28rem;
    row-gap:.28rem;
    padding:.45rem .38rem;
    border-radius:.6rem;
  }
  .stat-card .stat-icon { width:1.65rem; height:1.65rem; border-radius:.4rem; }
  .stat-card .stat-icon svg { width:.95rem; height:.95rem; }
  .stat-value { font-size:1.18rem; line-height:1.1; }
  .stat-label { font-size:var(--bfp-font-small); line-height:1.25; }
  .stat-label-full { display:none; }
  .stat-label-short { display:inline; }
  /* Keep the supplementary explanation available to assistive technology. */
  .stat-help { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip-path:inset(50%); white-space:nowrap; }
  .stat-card .stat-skeleton { width:1.8rem; height:1rem; margin:0; }
}
@media(max-width:720px) { .stats-grid { gap:.35rem; } }
@media(prefers-reduced-motion:reduce) { .spinning { animation:none; } }
</style>

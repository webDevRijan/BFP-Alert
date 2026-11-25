<template>
  <section class="heat-panel" :aria-label="t('title')">
    <div class="heat-head">
      <div>
        <h3>{{ t('title') }}</h3>
        <p>{{ t('help') }}</p>
      </div>
      <div class="heat-controls">
        <label>{{ t('period') }}
          <select v-model.number="days">
            <option :value="30">{{ t('days', { count: 30 }) }}</option>
            <option :value="90">{{ t('days', { count: 90 }) }}</option>
            <option :value="365">{{ t('days', { count: 365 }) }}</option>
          </select>
        </label>
        <button type="button" :disabled="loading" @click="load">{{ t('refresh') }}</button>
      </div>
    </div>
    <p v-if="loading" role="status">{{ t('loading') }}</p>
    <p v-if="error" role="alert">{{ t('error') }} <button type="button" @click="load">{{ t('common.retry') }}</button></p>
    <div v-if="data && !loading && !error" class="heat-stats" aria-live="polite">
      <span>{{ t('mapped') }} <strong>{{ visibleCount }}</strong></span>
      <span>{{ t('total') }} <strong>{{ data.total }}</strong></span>
      <span>{{ t('unmapped') }} <strong>{{ data.unmapped }}</strong></span>
    </div>
    <p v-if="data && !loading && !error && !cells.length" role="status">{{ t('empty') }}</p>
    <div ref="mapEl" class="heat-map" :aria-label="t('title')" />
    <div class="heat-legend">
      <span>{{ t('low') }}</span><i></i><span>{{ t('high') }}</span>
    </div>
    <p class="heat-note">{{ t('note') }}</p>
    <details v-if="cells.length">
      <summary>{{ t('areas') }}</summary>
      <ul class="heat-areas">
        <li v-for="cell in ranked" :key="cell.lat + ':' + cell.lng">
          <button type="button" @click="focus(cell)">{{ cell.lat.toFixed(2) }}, {{ cell.lng.toFixed(2) }} — {{ cell.count }}</button>
        </li>
      </ul>
    </details>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import api from '../services/api';
import { useI18n } from '../composables/useI18n';

const props = defineProps({
  admin: Boolean,
  position: { type: Object, default: null },
  radius: { type: Number, default: 0 },
});
const { t } = useI18n({
  en: {
    title: 'Fire frequency heatmap', help: 'Explore the concentration of BFP-verified fires by verification date.',
    period: 'Period', days: 'Last {count} days', refresh: 'Refresh', loading: 'Loading fire history…',
    error: 'Fire history could not be loaded.', mapped: 'Fires on this map', total: 'Total in authorized area',
    unmapped: 'Without usable coordinates', empty: 'No mapped fires for this period and area.',
    low: 'Fewer fires', high: 'More fires', note: 'Approximate 1 km cells. Red intensity represents historical frequency, not severity, an active fire, or a prediction of future risk. Each fire is counted once.',
    areas: 'Highest-count mapped areas (coordinates and fire count)',
  },
  fil: {
    title: 'Heatmap ng dalas ng sunog', help: 'Tingnan ang dami ng mga sunog na beripikado ng BFP ayon sa petsa ng beripikasyon.',
    period: 'Panahon', days: 'Huling {count} araw', refresh: 'I-refresh', loading: 'Naglo-load ng kasaysayan ng sunog…',
    error: 'Hindi ma-load ang kasaysayan ng sunog.', mapped: 'Mga sunog sa mapa', total: 'Kabuuan sa sakop na lugar',
    unmapped: 'Walang magagamit na koordinado', empty: 'Walang sunog na maipapakita sa napiling panahon at lugar.',
    low: 'Mas kaunti', high: 'Mas marami', note: 'Tinatayang 1 km na mga lugar. Ang tindi ng pula ay dalas ng nakaraang sunog, hindi kalubhaan, aktibong sunog o hula sa panganib. Isang beses lamang binibilang ang bawat sunog.',
    areas: 'Mga lugar na may pinakamaraming sunog (koordinado at bilang)',
  },
});
const days = ref(90);
const data = ref(null);
const error = ref(false);
const loading = ref(false);
const mapEl = ref(null);
let map, canvas, observer, request;
let generation = 0;
const cells = computed(() => (data.value?.cells || []).filter(cell => {
  if (!props.position || !props.radius) return true;
  return L.latLng(props.position.lat, props.position.lng).distanceTo([cell.lat, cell.lng]) <= props.radius * 1000;
}));
const visibleCount = computed(() => cells.value.reduce((n, cell) => n + cell.count, 0));
const ranked = computed(() => [...cells.value].sort((a,b) => b.count - a.count).slice(0,10));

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
    const alpha = Math.min(.9, .22 + .12 * Math.log2(cell.count + 1));
    const gradient = ctx.createRadialGradient(p.x,p.y,0,p.x,p.y,radius);
    gradient.addColorStop(0, 'rgba(185,28,28,' + alpha + ')');
    gradient.addColorStop(.45, 'rgba(220,38,38,' + alpha * .65 + ')');
    gradient.addColorStop(1, 'rgba(220,38,38,0)');
    ctx.fillStyle = gradient;
    ctx.fillRect(p.x-radius,p.y-radius,radius*2,radius*2);
  }
}
function fit() {
  if (!map) return;
  if (props.position && props.radius) {
    map.fitBounds(L.latLng(props.position.lat, props.position.lng).toBounds(props.radius * 2000), { maxZoom: 14 });
  } else if (cells.value.length) {
    map.fitBounds(L.latLngBounds(cells.value.map(c => [c.lat,c.lng])), { padding: [35,35], maxZoom: 13 });
  } else {
    map.setView([13.3233,121.3028], 10);
  }
  draw();
}
function focus(cell) { map?.setView([cell.lat, cell.lng], 13); }
async function load() {
  const id = ++generation;
  request?.abort();
  request = new AbortController();
  loading.value = true;
  error.value = false;
  data.value = null;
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
  map.on('move zoom resize viewreset', draw);
  observer = new ResizeObserver(() => { map?.invalidateSize(); draw(); });
  observer.observe(mapEl.value);
  load();
});
onBeforeUnmount(() => { generation++; request?.abort(); observer?.disconnect(); map?.remove(); map = null; canvas = null; });
</script>

<style scoped>
.heat-panel { min-width:0; border:1px solid var(--border-light); background:var(--bg-secondary); color:var(--text-primary); padding:.85rem; border-radius:.75rem; }
.heat-head,.heat-controls,.heat-stats,.heat-legend { display:flex; align-items:center; flex-wrap:wrap; gap:.65rem; }
.heat-head { justify-content:space-between; }
h3 { margin:0; font-size:var(--bfp-font-subtitle,1.05rem); }
p { margin:.4rem 0; color:var(--text-secondary); font-size:var(--bfp-font-meta,.85rem); line-height:1.5; }
label { display:flex; gap:.4rem; align-items:center; font-size:.85rem; }
select,button { font:inherit; border:1px solid var(--border-light); border-radius:.45rem; background:var(--bg-secondary); color:var(--text-primary); padding:.4rem .65rem; }
button { cursor:pointer; } .heat-controls button { background:#dc2626;color:white;border-color:#dc2626; }
button:disabled { opacity:.5; cursor:not-allowed; }
.heat-stats { margin:.75rem 0; font-size:.8rem; }
.heat-stats span { flex:1; min-width:9rem; border:1px solid var(--border-light); padding:.5rem; border-radius:.4rem; }
.heat-stats strong { display:block; font-size:1.25rem; }
.heat-map { height:clamp(320px,55vh,600px); width:100%; border-radius:.5rem; isolation:isolate; margin-top:.65rem; }
.heat-legend { font-size:.75rem; margin-top:.6rem; }
.heat-legend i { width:100px; height:10px; border-radius:3px; background:linear-gradient(90deg,rgba(220,38,38,.12),#b91c1c); }
.heat-areas { display:flex; flex-wrap:wrap; gap:.4rem; padding:0; list-style:none; }
summary { cursor:pointer; font-size:.85rem; }
</style>

<template>
  <div class="chart-shell" :style="{ height: `${height}px` }">
    <canvas ref="canvas" role="img" :aria-label="title"></canvas>
    <div v-if="!labels.length" class="chart-empty" aria-hidden="true">
      {{ emptyText }}
    </div>
  </div>
</template>

<script setup>
import { Chart, registerables } from "chart.js";
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";

Chart.register(...registerables);

const props = defineProps({
  title: { type: String, required: true },
  type: { type: String, default: "bar" },
  labels: { type: Array, default: () => [] },
  datasets: { type: Array, default: () => [] },
  height: { type: Number, default: 290 },
  indexAxis: { type: String, default: "x" },
  reducedMotion: { type: Boolean, default: false },
  themeKey: { type: String, default: "" },
  emptyText: { type: String, default: "No data for the selected filters." },
});

const canvas = ref(null);
let chart = null;
let scheduled = false;

function css(variable, fallback) {
  if (typeof document === "undefined") return fallback;
  return (
    getComputedStyle(document.documentElement)
      .getPropertyValue(variable)
      .trim() || fallback
  );
}

function cloneDatasets() {
  return props.datasets.map((dataset) => ({ ...dataset }));
}

function options() {
  const text = css("--text-secondary", "#64748b");
  const primary = css("--text-primary", "#0f172a");
  const border = css("--border-light", "#e2e8f0");
  const background = css("--bg-secondary", "#ffffff");
  const mediaReduced =
    typeof window !== "undefined" &&
    window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
  const reduced = props.reducedMotion || mediaReduced;

  return {
    responsive: true,
    maintainAspectRatio: false,
    indexAxis: props.indexAxis,
    animation: reduced ? false : { duration: 320 },
    interaction: { intersect: false, mode: "nearest" },
    plugins: {
      legend: {
        display: props.datasets.length > 1 || props.type === "doughnut",
        position: "bottom",
        labels: {
          color: text,
          boxWidth: 10,
          boxHeight: 10,
          padding: 12,
          usePointStyle: true,
          font: { size: 10, weight: 600 },
        },
      },
      tooltip: {
        backgroundColor: background,
        titleColor: primary,
        bodyColor: text,
        borderColor: border,
        borderWidth: 1,
        padding: 9,
        displayColors: true,
      },
    },
    scales:
      props.type === "doughnut"
        ? undefined
        : {
            x: {
              ticks: {
                color: text,
                maxRotation: props.indexAxis === "y" ? 0 : 35,
                autoSkip: true,
                maxTicksLimit: 12,
                font: { size: 10 },
              },
              grid: { color: border, drawBorder: false },
              border: { color: border },
            },
            y: {
              beginAtZero: true,
              ticks: { color: text, precision: 0, font: { size: 10 } },
              grid: { color: border, drawBorder: false },
              border: { color: border },
            },
          },
  };
}

function createChart() {
  if (!canvas.value) return;
  chart = new Chart(canvas.value, {
    type: props.type,
    data: {
      labels: [...props.labels],
      datasets: cloneDatasets(),
    },
    options: options(),
  });
}

function syncChart() {
  scheduled = false;
  if (!canvas.value) return;

  if (!chart) {
    createChart();
    return;
  }

  const typeChanged = chart.config.type !== props.type;
  const axisChanged = chart.options?.indexAxis !== props.indexAxis;

  if (typeChanged || axisChanged) {
    chart.destroy();
    chart = null;
    createChart();
    return;
  }

  chart.data.labels = [...props.labels];
  chart.data.datasets = cloneDatasets();
  chart.options = options();
  chart.update(props.reducedMotion ? "none" : undefined);
}

function scheduleSync() {
  if (scheduled) return;
  scheduled = true;
  nextTick(syncChart);
}

function image() {
  return chart?.toBase64Image("image/png", 1) ?? null;
}

watch(
  () => [
    props.type,
    props.labels,
    props.datasets,
    props.indexAxis,
    props.reducedMotion,
    props.themeKey,
  ],
  scheduleSync,
  { deep: true },
);

onMounted(scheduleSync);
onBeforeUnmount(() => {
  chart?.destroy();
  chart = null;
});

defineExpose({ image, render: scheduleSync });
</script>

<style scoped>
.chart-shell {
  position: relative;
  width: 100%;
  min-height: 200px;
}

.chart-empty {
  position: absolute;
  inset: 0;
  display: grid;
  place-items: center;
  padding: 1rem;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small, 0.75rem);
  text-align: center;
  pointer-events: none;
}
</style>

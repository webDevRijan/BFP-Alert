<template>
  <div class="chart-shell" :style="{ height: `${height}px` }">
    <canvas ref="canvas" role="img" :aria-label="title"></canvas>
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
});

const canvas = ref(null);
let chart = null;

function css(variable, fallback) {
  return getComputedStyle(document.documentElement).getPropertyValue(variable).trim() || fallback;
}

function render() {
  if (!canvas.value) return;
  chart?.destroy();

  const text = css("--text-secondary", "#64748b");
  const border = css("--border-light", "#e2e8f0");
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  chart = new Chart(canvas.value, {
    type: props.type,
    data: {
      labels: props.labels,
      datasets: props.datasets,
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      indexAxis: props.indexAxis,
      animation: reducedMotion ? false : { duration: 450 },
      plugins: {
        legend: {
          display: props.datasets.length > 1 || props.type === "doughnut",
          position: "bottom",
          labels: { color: text, boxWidth: 12, usePointStyle: true },
        },
        tooltip: {
          backgroundColor: css("--bg-primary", "#ffffff"),
          titleColor: css("--text-primary", "#0f172a"),
          bodyColor: text,
          borderColor: border,
          borderWidth: 1,
        },
      },
      scales: props.type === "doughnut" ? undefined : {
        x: { ticks: { color: text, maxRotation: 45 }, grid: { color: border } },
        y: { beginAtZero: true, ticks: { color: text, precision: 0 }, grid: { color: border } },
      },
    },
  });
}

function image() {
  return chart?.toBase64Image("image/png", 1) ?? null;
}

watch(
  () => [props.type, props.labels, props.datasets, props.indexAxis],
  () => nextTick(render),
  { deep: true },
);

onMounted(render);
onBeforeUnmount(() => chart?.destroy());
defineExpose({ image, render });
</script>

<style scoped>
.chart-shell { position: relative; width: 100%; min-height: 220px; }
</style>

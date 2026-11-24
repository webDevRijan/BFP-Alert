<template>
  <svg
    class="sos-vector-art"
    :class="{ 'is-open': coverOpen, 'is-pressed': pressed, 'is-compact': compact }"
    viewBox="0 0 240 244"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
    focusable="false"
  >
    <!-- Simple flat vector graphics: solid colors and strokes, no gradients or 3D. -->
    <g v-if="!compact && coverOpen" class="sos-hold-ring">
      <circle cx="120" cy="149" r="85" fill="none" stroke="#e5e7eb" stroke-width="7" />
      <circle cx="120" cy="149" r="85" fill="none" stroke="#dc2626"
        stroke-width="7" stroke-linecap="round"
        :stroke-dasharray="534.071"
        :stroke-dashoffset="534.071 * (1 - Math.min(100, Math.max(0, progress)) / 100)"
        transform="rotate(-90 120 149)"
      />
    </g>

    <!-- Clean stationary outer ring. -->
    <circle cx="120" cy="149" r="76" fill="#eff1f5" stroke="#505967" stroke-width="4" />

    <!-- Flat SOS button: animated scale and a solid-color ripple on press. -->
    <circle class="sos-pulse" cx="120" cy="149" r="69" fill="none" stroke="#ef4444" stroke-width="5" />
    <g class="sos-actuator">
      <circle class="sos-red-face" cx="120" cy="149" r="68" fill="#e5222d" stroke="#9f1239" stroke-width="4" />
      <text x="120" y="162" font-size="40" font-weight="900" text-anchor="middle"
        fill="#ffffff" font-family="Arial, Helvetica, sans-serif" letter-spacing="1.5">SOS</text>
    </g>

    <!-- Translucent, hinged flat-vector guard. Click it first to open. -->
    <g class="sos-cover-closed">
      <path d="M51 106 C51 60 81 42 120 42 C159 42 189 60 189 106 L189 162
        C189 184 159 194 120 194 C81 194 51 184 51 162 Z"
        fill="#bde5f9" fill-opacity=".4" stroke="#536a7a" stroke-width="4" />
      <path d="M65 106 C65 80 88 64 120 64 C152 64 175 80 175 106"
        fill="none" stroke="#ffffff" stroke-opacity=".75" stroke-width="5" />
      <path d="M61 173 C82 191 158 191 179 173"
        fill="none" stroke="#6e96ad" stroke-width="3" />
      <path d="M103 190 L137 190" stroke="#536a7a" stroke-width="7" stroke-linecap="round" />
    </g>

    <!-- In the open state the safety cover folds upward, clear of the button. -->
    <g class="sos-cover-open">
      <path d="M50 78 C50 33 81 15 120 15 C159 15 190 33 190 78
        C190 100 158 109 120 109 C82 109 50 100 50 78 Z"
        fill="#bde5f9" fill-opacity=".32" stroke="#536a7a" stroke-width="4" />
      <path d="M64 71 C67 45 88 31 115 29" fill="none"
        stroke="#ffffff" stroke-opacity=".75" stroke-width="5" stroke-linecap="round" />
      <path d="M55 81 C79 107 161 107 185 81" fill="none" stroke="#7899ac" stroke-width="3" />
      <rect x="103" y="89" width="34" height="10" rx="4" fill="#becbd6" stroke="#536a7a" stroke-width="2" />
    </g>
  </svg>
</template>

<script setup>
defineProps({
  coverOpen: { type: Boolean, default: false },
  pressed: { type: Boolean, default: false },
  progress: { type: Number, default: 0 },
  compact: { type: Boolean, default: false },
});
</script>

<style scoped>
.sos-vector-art { display: block; width: 100%; height: auto; overflow: visible; pointer-events: none; }
.sos-actuator { transform-origin: 120px 149px; transition: transform .18s ease-out; }
.sos-red-face { transition: fill .16s ease; }
.sos-vector-art.is-pressed .sos-actuator { transform: scale(.91); }
.sos-vector-art.is-pressed .sos-red-face { fill: #be123c; }
.sos-pulse { opacity: 0; transform-origin: 120px 149px; }
.sos-vector-art.is-pressed .sos-pulse { animation: sos-vector-pulse .75s ease-out infinite; }
@keyframes sos-vector-pulse {
  0% { opacity: .65; transform: scale(.95); }
  100% { opacity: 0; transform: scale(1.27); }
}
.sos-cover-closed,.sos-cover-open {
  transform-origin: 120px 84px;
  transition: transform .35s ease, opacity .26s ease;
}
.sos-cover-open { opacity: 0; transform: translateY(25px) scaleY(.45); }
.sos-vector-art.is-open .sos-cover-open { opacity: 1; transform: none; }
.sos-vector-art.is-open .sos-cover-closed { opacity: 0; transform: translateY(-45px) scaleY(.5); }
.sos-vector-art.is-compact .sos-pulse, .sos-vector-art.is-compact .sos-cover-closed, .sos-vector-art.is-compact .sos-cover-open { display: none; }
@media (prefers-reduced-motion: reduce) {
  .sos-actuator, .sos-red-face, .sos-cover-closed, .sos-cover-open { transition: none; }
  .sos-vector-art.is-pressed .sos-pulse { animation: none; }
}
</style>

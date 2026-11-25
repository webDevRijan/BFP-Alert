<template>
  <svg
    class="sos-vector-art"
    :class="{ 'is-open': coverOpen, 'is-pressed': pressed }"
    viewBox="0 0 240 244"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
    focusable="false"
  >
    <!-- One red, one neutral gray, no outlines or gradients on the button. -->
    <g v-if="!compact && coverOpen" class="sos-hold-ring">
      <circle cx="120" cy="147" r="99" fill="none" stroke="#d1d5db" stroke-width="6" />
      <circle cx="120" cy="147" r="99" fill="none" stroke="#e11d2e"
        stroke-width="7" stroke-linecap="round"
        stroke-dasharray="622.035"
        :stroke-dashoffset="622.035 * (1 - Math.min(100, Math.max(0, progress)) / 100)"
        transform="rotate(-90 120 147)" />
    </g>

    <!-- Simple fixed gray oval pedestal; flat vector fills. -->
    <path
      d="M29 166 C29 143 69 127 120 127 C171 127 211 143 211 166
         L211 190 C211 212 171 228 120 228 C69 228 29 212 29 190 Z"
      fill="#9ca3af"
    />
    <ellipse cx="120" cy="164" rx="91" ry="39" fill="#9ca3af" />

    <!-- Angled red cap: its ellipse and visible side are the SAME solid red.
         The entire cap slides down while pressed, then returns on release. -->
    <g class="sos-actuator">
      <path
        d="M44 132 C44 111 78 96 120 96 C162 96 196 111 196 132
           L196 157 C196 178 162 194 120 194 C78 194 44 178 44 157 Z"
        fill="#e11d2e"
      />
      <ellipse cx="120" cy="132" rx="76" ry="36" fill="#e11d2e" />
      <text x="120" y="146" text-anchor="middle"
        font-family="Arial, Helvetica, sans-serif"
        font-size="42" font-weight="900" letter-spacing="1.5" fill="#ffffff">SOS</text>
    </g>

    <!-- One transparent safety hood, without shine, reflections, or decorative rims. -->
    <g class="sos-cover-closed">
      <path
        d="M43 104 C43 59 76 42 120 42 C164 42 197 59 197 104
           L197 161 C197 184 163 198 120 198 C77 198 43 184 43 161 Z"
        fill="#d8eef9" fill-opacity=".25"
        stroke="#a4b4c0" stroke-width="2.5"
      />
      <ellipse cx="120" cy="104" rx="77" ry="34"
        fill="none" stroke="#a4b4c0" stroke-width="2" />
    </g>
    <g class="sos-cover-open">
      <path
        d="M44 78 C44 36 78 17 120 17 C162 17 196 36 196 78
           C196 99 163 112 120 112 C77 112 44 99 44 78 Z"
        fill="#d8eef9" fill-opacity=".25"
        stroke="#a4b4c0" stroke-width="2.5"
      />
      <ellipse cx="120" cy="78" rx="76" ry="34"
        fill="none" stroke="#a4b4c0" stroke-width="2" />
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
.sos-actuator { transform: translateY(0); transition: transform .15s ease-out; }
.sos-vector-art.is-pressed .sos-actuator { transform: translateY(17px); }
.sos-cover-closed, .sos-cover-open { transition: opacity .3s ease, transform .35s ease; transform-origin: 120px 85px; }
.sos-cover-open { opacity: 0; transform: translateY(20px) scaleY(.6); }
.sos-vector-art.is-open .sos-cover-open { opacity: 1; transform: none; }
.sos-vector-art.is-open .sos-cover-closed { opacity: 0; transform: translateY(-42px) scaleY(.5); }
:global(html.reduce-motion) .sos-vector-art * { transition: none !important; }
@media (prefers-reduced-motion: reduce) {
  .sos-actuator, .sos-cover-closed, .sos-cover-open { transition: none; }
}
</style>

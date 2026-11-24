<template>
  <svg
    class="sos-vector-art"
    :class="{ 'is-open': coverOpen, 'is-pressed': pressed, 'is-compact': compact }"
    viewBox="0 0 240 244"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
    focusable="false"
  >
    <!-- All shading is drawn with separate SOLID-COLOR vector shapes.
         The button is an angled oval on a base, not a flat circle. -->
    <g v-if="!compact && coverOpen" class="sos-hold-ring">
      <circle cx="120" cy="145" r="99" fill="none" stroke="#d1d5db" stroke-width="5" />
      <circle cx="120" cy="145" r="99" fill="none" stroke="#dc2626" stroke-width="7"
        stroke-linecap="round" :stroke-dasharray="622.035"
        :stroke-dashoffset="622.035 * (1 - Math.min(100, Math.max(0, progress)) / 100)"
        transform="rotate(-90 120 145)" />
    </g>

    <!-- Fixed gray cylindrical mounting ring with an elliptical top. -->
    <path d="M29 164 C29 141 69 124 120 124 C171 124 211 141 211 164
      L211 193 C211 215 171 230 120 230 C69 230 29 215 29 193 Z"
      fill="#51555e" stroke="#242933" stroke-width="3.5" stroke-linejoin="round" />
    <path d="M29 175 C38 199 71 212 120 212 C169 212 202 199 211 175
      L211 193 C211 215 171 230 120 230 C69 230 29 215 29 193 Z"
      fill="#626873" stroke="#242933" stroke-width="2.5" />
    <ellipse cx="120" cy="164" rx="91" ry="39" fill="#a1a7b0" stroke="#242933" stroke-width="3.5" />
    <ellipse cx="120" cy="163" rx="80" ry="34" fill="#747c87" stroke="#3d424d" stroke-width="3" />

    <!-- Hinge connects the clear cover to the button mounting ring. -->
    <path v-if="!compact" d="M105 90 L105 128 L135 128 L135 90 Z"
      fill="#a9b2bb" stroke="#444e5c" stroke-width="3" />

    <!-- Optional red press halo; it never sends an alert by itself. -->
    <ellipse class="sos-pulse" cx="120" cy="132" rx="75" ry="40"
      fill="none" stroke="#ee2938" stroke-width="5" />

    <!-- Moving red cap. Its visible angled side is a solid dark-red shape,
         with a bright red ellipse on top. Only THIS group moves down. -->
    <g class="sos-actuator">
      <path d="M48 136 C48 114 80 98 120 98 C160 98 192 114 192 136
        L192 159 C192 181 160 195 120 195 C80 195 48 181 48 159 Z"
        fill="#b20b1d" stroke="#810a18" stroke-width="3.5" stroke-linejoin="round" />
      <path d="M49 150 C53 171 82 183 120 183 C158 183 187 171 191 150
        L191 159 C187 180 158 193 120 193 C82 193 53 180 49 159 Z"
        fill="#d31325" stroke="#810a18" stroke-width="2" />
      <ellipse cx="120" cy="135" rx="72" ry="38" fill="#f31627"
        stroke="#8c0919" stroke-width="3.5" />
      <text x="120" y="146" text-anchor="middle" font-family="Arial, Helvetica, sans-serif"
        font-size="39" font-weight="900" fill="#ffffff" letter-spacing="1">SOS</text>
    </g>

    <!-- Clear protective cover: an unreflective blue-tinted vector dome.
         Closed state overlays the red cap; open state rests above it. -->
    <g class="sos-cover-closed" v-if="!compact">
      <path d="M43 104 C43 58 76 42 120 42 C164 42 197 58 197 104
        L197 161 C197 184 163 199 120 199 C77 199 43 184 43 161 Z"
        fill="#b9e2f8" fill-opacity=".30" stroke="#5a7385" stroke-width="4" />
      <ellipse cx="120" cy="108" rx="77" ry="37"
        fill="#e1f3fe" fill-opacity=".15" stroke="#769cb1" stroke-width="2.5" />
      <path d="M55 166 C75 194 165 194 185 166" fill="none" stroke="#7394a8" stroke-width="3" />
      <rect x="104" y="190" width="32" height="10" rx="3" fill="#b8c8d5" stroke="#5a7385" stroke-width="2" />
    </g>
    <g class="sos-cover-open" v-if="!compact">
      <path d="M45 78 C45 36 78 16 120 16 C162 16 195 36 195 78
        C195 101 161 112 120 112 C79 112 45 101 45 78 Z"
        fill="#b9e2f8" fill-opacity=".31" stroke="#5a7385" stroke-width="4" />
      <ellipse cx="120" cy="78" rx="75" ry="34"
        fill="#e1f3fe" fill-opacity=".12" stroke="#769cb1" stroke-width="2.5" />
      <path d="M56 83 C76 108 164 108 184 83" fill="none" stroke="#7394a8" stroke-width="3" />
      <rect x="104" y="104" width="32" height="9" rx="3" fill="#b8c8d5" stroke="#5a7385" stroke-width="2" />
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
/* A press physically lowers the red cap, while the gray pedestal stays still.
   A short easing gives an obvious down-and-up travel on tap/release. */
.sos-actuator { transform: translateY(0); transition: transform .12s ease-out; }
.sos-vector-art.is-pressed .sos-actuator { transform: translateY(14px); }
.sos-pulse { opacity: 0; transform-origin: 120px 132px; }
.sos-vector-art.is-pressed .sos-pulse { animation: sos-button-impact .65s ease-out infinite; }
@keyframes sos-button-impact {
  0% { opacity: .7; transform: scale(1); }
  100% { opacity: 0; transform: scale(1.22); }
}
.sos-cover-closed, .sos-cover-open { transform-origin: 120px 84px; transition: transform .38s ease, opacity .3s ease; }
.sos-cover-open { opacity: 0; transform: translateY(20px) scaleY(.6); }
.sos-vector-art.is-open .sos-cover-open { opacity: 1; transform: none; }
.sos-vector-art.is-open .sos-cover-closed { opacity: 0; transform: translateY(-46px) scaleY(.48); }
.sos-vector-art.is-compact .sos-pulse { display: none; }
@media (prefers-reduced-motion: reduce) {
  .sos-actuator, .sos-cover-closed, .sos-cover-open { transition: none; }
  .sos-vector-art.is-pressed .sos-pulse { animation: none; }
}
</style>

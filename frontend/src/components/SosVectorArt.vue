<template>
  <svg
    class="sos-vector-art"
    :class="{ 'is-open': coverOpen, 'is-pressed': pressed, 'is-compact': compact }"
    viewBox="0 0 240 244"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
    focusable="false"
  >
    <!-- The entire mechanism uses solid, flat vector fills: no gradients or images. -->
    <g class="sos-hold-ring" v-if="!compact && coverOpen">
      <circle cx="120" cy="130" r="91" fill="none" stroke="#d1d5db" stroke-width="5" />
      <circle
        cx="120" cy="130" r="91"
        fill="none" stroke="#dc2626" stroke-width="7"
        stroke-linecap="round"
        stroke-dasharray="572"
        :stroke-dashoffset="572 * (1 - Math.min(100, Math.max(0, progress)) / 100)"
        transform="rotate(-90 120 130)"
      />
    </g>

    <!-- Gray cylindrical switch base, shown as stacked side and top contours. -->
    <path d="M42 150 C42 131 77 119 120 119 C163 119 198 131 198 150 L198 171 C198 190 163 204 120 204 C77 204 42 190 42 171 Z"
      fill="#454b55" stroke="#252a31" stroke-width="3.5" />
    <path d="M42 153 C48 170 79 181 120 181 C161 181 192 170 198 153 L198 169 C194 187 160 199 120 199 C80 199 46 187 42 169 Z"
      fill="#515966" stroke="#252a31" stroke-width="2" />
    <ellipse cx="120" cy="149" rx="78" ry="35" fill="#949ca5" stroke="#303640" stroke-width="3" />
    <ellipse cx="120" cy="146" rx="66" ry="28" fill="#666e78" stroke="#343b43" stroke-width="3" />
    <ellipse cx="120" cy="140" rx="61" ry="24" fill="#b0b7c0" stroke="#3f4853" stroke-width="2.5" />

    <!-- Rear hinge linking the lid to the metal base. -->
    <path d="M106 96 L106 117 L134 117 L134 96 Z" fill="#7c8794" stroke="#333b47" stroke-width="3" />
    <path d="M111 96 V113 M129 96 V113" stroke="#d9e1e9" stroke-width="3" />

    <g class="sos-alert-rays" :class="{ 'rays-visible': coverOpen }">
      <path d="M36 114 L12 106 L18 98 Z" fill="#e11d2e" />
      <path d="M30 132 L7 131 L9 122 Z" fill="#e11d2e" />
      <path d="M38 149 L15 158 L12 150 Z" fill="#e11d2e" />
      <path d="M204 114 L228 106 L222 98 Z" fill="#e11d2e" />
      <path d="M210 132 L233 131 L231 122 Z" fill="#e11d2e" />
      <path d="M202 149 L225 158 L228 150 Z" fill="#e11d2e" />
    </g>

    <!-- Red actuator: the entire cap physically travels downward while held. -->
    <g class="sos-actuator" :style="{ '--press-travel': (pressed ? 10 : progress * 0.1) + 'px' }">
      <path d="M57 124 C57 105 85 94 120 94 C155 94 183 105 183 124 L183 145 C183 163 155 174 120 174 C85 174 57 163 57 145 Z"
        fill="#b80b1a" stroke="#780414" stroke-width="3.5" />
      <path d="M57 125 C60 145 85 156 120 156 C155 156 180 145 183 125 L183 143 C180 162 155 171 120 171 C85 171 60 162 57 143 Z"
        fill="#d20a1a" stroke="#780414" stroke-width="2.5" />
      <ellipse cx="120" cy="124" rx="63" ry="32" fill="#ef1825" stroke="#8f0615" stroke-width="3.5" />
      <ellipse cx="120" cy="119" rx="56" ry="26" fill="#f31b28" stroke="#ef1825" stroke-width="2" />
      <text x="120" y="134" font-size="32" font-weight="900" text-anchor="middle" fill="#ffffff"
        letter-spacing="1.2" font-family="Arial, Helvetica, sans-serif">SOS</text>
    </g>

    <!-- Protective cover is translucent flat vector art, never a rectangle. -->
    <g class="sos-cover-closed">
      <path d="M47 111 C47 69 75 52 120 52 C165 52 193 69 193 111 L193 145 C193 166 161 176 120 176 C79 176 47 166 47 145 Z"
        fill="#d8f0fd" fill-opacity=".43" stroke="#617486" stroke-width="4" />
      <ellipse cx="120" cy="108" rx="73" ry="32" fill="#eff9ff" fill-opacity=".25" stroke="#617486" stroke-width="3" />
      <path d="M55 141 C55 164 185 164 185 141" fill="none" stroke="#8faec1" stroke-width="3" />
      <path d="M72 76 C86 67 99 64 112 63" fill="none" stroke="#ffffff" stroke-opacity=".8" stroke-width="5" stroke-linecap="round" />
      <path d="M105 166 L135 166 L135 174 L105 174 Z" fill="#aebfcd" stroke="#617486" stroke-width="2.5" />
      <rect x="103" y="54" width="34" height="11" rx="5.5" fill="#6b7887" stroke="#414b58" stroke-width="2" />
    </g>

    <!-- Raised lid visible once opened: clear curved polycarbonate canopy. -->
    <g class="sos-cover-open">
      <path d="M44 67 C44 28 76 13 120 13 C164 13 196 28 196 67 L196 80 C196 103 162 115 120 115 C78 115 44 103 44 80 Z"
        fill="#d9f1ff" fill-opacity=".33" stroke="#586f82" stroke-width="3.5" />
      <ellipse cx="120" cy="78" rx="76" ry="34" fill="#e9f6ff" fill-opacity=".28" stroke="#586f82" stroke-width="3" />
      <path d="M54 76 C60 97 88 106 120 106 C152 106 180 97 186 76"
        fill="none" stroke="#a7cbdf" stroke-width="2.5" />
      <path d="M60 58 C74 31 92 27 109 25" fill="none" stroke="#ffffff" stroke-opacity=".8" stroke-width="5" stroke-linecap="round" />
      <path d="M105 106 L135 106 L135 114 L105 114 Z" fill="#aebfcd" stroke="#617486" stroke-width="2.5" />
      <rect x="104" y="62" width="32" height="11" rx="4" fill="#c4d5e1" stroke="#566b7d" stroke-width="2.5" />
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
.sos-cover-closed, .sos-cover-open {
  transform-origin: 120px 93px;
  transition: transform .5s ease, opacity .35s ease;
}
.sos-cover-open { opacity: 0; transform: translateY(20px) scaleY(.5); }
.sos-vector-art.is-open .sos-cover-open { opacity: 1; transform: none; }
.sos-vector-art.is-open .sos-cover-closed { opacity: 0; transform: translateY(-55px) scaleY(.45); }
.sos-actuator { transform: translateY(var(--press-travel, 0px)); transition: transform .06s linear; }
.sos-alert-rays { opacity: 0; transition: opacity .18s ease; }
.sos-alert-rays.rays-visible { opacity: 1; }
.sos-vector-art.is-compact .sos-alert-rays { opacity: 1; }
.sos-hold-ring { pointer-events: none; }
@media (prefers-reduced-motion: reduce) {
  .sos-cover-closed, .sos-cover-open, .sos-actuator, .sos-alert-rays { transition: none; }
}
</style>

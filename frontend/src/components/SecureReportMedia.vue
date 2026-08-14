<template>
  <div class="secure-media">
    <div
      v-if="loading"
      class="media-skeleton"
      :aria-label="t('secure.loading')"
    ></div>

    <template v-else-if="objectUrl">
      <div class="preview-stage">
        <img
          v-if="safeType === 'image'"
          :src="objectUrl"
          :alt="t('secure.photoAlt')"
        />

        <video
          v-else
          :src="objectUrl"
          preload="metadata"
          muted
        ></video>

        <span class="media-type-badge">
          <ImageIcon
            v-if="safeType === 'image'"
            :size="14"
          />
          <Video v-else :size="14" />
          {{
            safeType === "image"
              ? t("secure.photo")
              : t("secure.video")
          }}
        </span>
      </div>

      <button
        type="button"
        class="open-btn"
        @click="previewOpen = true"
      >
        <Expand :size="16" />
        {{ t("secure.openEvidence") }}
      </button>
    </template>

    <div v-else class="media-error">
      <ImageOff :size="22" />
      <span>{{ t("secure.unavailable") }}</span>
    </div>

    <EvidencePreviewModal
      v-model="previewOpen"
      :src="objectUrl"
      :media-type="safeType"
      :alt="t('secure.photoAlt')"
      :filename="displayFilename"
      :file-size="displayFileSize"
    />
  </div>
</template>

<script setup>
import {
  computed,
  onBeforeUnmount,
  onMounted,
  ref,
  watch,
} from "vue";
import {
  Expand,
  Image as ImageIcon,
  ImageOff,
  Video,
} from "lucide-vue-next";
import api from "../services/api";
import { useI18n } from "../composables/useI18n";
import EvidencePreviewModal from "./EvidencePreviewModal.vue";

const props = defineProps({
  media: {
    type: Object,
    required: true,
  },
});

const messages = {
  en: {
    "secure.loading": "Loading evidence",
    "secure.photoAlt": "Submitted incident evidence",
    "secure.photo": "Photo",
    "secure.video": "Video",
    "secure.openEvidence": "Open evidence",
    "secure.unavailable": "Evidence unavailable",
  },
  fil: {
    "secure.loading": "Naglo-load ng ebidensya",
    "secure.photoAlt": "Isinumiteng ebidensya ng insidente",
    "secure.photo": "Larawan",
    "secure.video": "Video",
    "secure.openEvidence": "Buksan ang ebidensya",
    "secure.unavailable": "Hindi available ang ebidensya",
  },
};

const { t } = useI18n(messages);

const loading = ref(true);
const objectUrl = ref("");
const previewOpen = ref(false);

const safeType = computed(() =>
  props.media?.type === "video" ? "video" : "image",
);

const displayFilename = computed(() =>
  String(
    props.media?.original_name ||
    props.media?.original_filename ||
    props.media?.filename ||
    props.media?.file_name ||
    "",
  ).trim(),
);

const displayFileSize = computed(() =>
  props.media?.size_bytes ??
  props.media?.file_size ??
  props.media?.size ??
  "",
);

async function loadMedia() {
  loading.value = true;
  previewOpen.value = false;

  if (objectUrl.value) {
    URL.revokeObjectURL(objectUrl.value);
    objectUrl.value = "";
  }

  try {
    if (!props.media?.endpoint) {
      throw new Error("Missing evidence endpoint.");
    }

    const { data } = await api.get(
      props.media.endpoint,
      {
        responseType: "blob",
      },
    );

    objectUrl.value =
      URL.createObjectURL(data);
  } catch {
    objectUrl.value = "";
  } finally {
    loading.value = false;
  }
}

watch(
  () => props.media?.endpoint,
  (next, previous) => {
    if (
      next &&
      previous &&
      next !== previous
    ) {
      loadMedia();
    }
  },
);

onMounted(loadMedia);

onBeforeUnmount(() => {
  previewOpen.value = false;

  if (objectUrl.value) {
    URL.revokeObjectURL(objectUrl.value);
  }
});
</script>

<style scoped>
.secure-media {
  display: flex;
  width: 100%;
  min-width: 0;
  height: 100%;
  overflow: hidden;
  flex-direction: column;
  border: 1px solid var(--border-light);
  border-radius: 0.72rem;
  background: var(--bg-primary);
}

.preview-stage {
  position: relative;
  display: grid;
  width: 100%;
  min-height: 10rem;
  flex: 1;
  place-items: center;
  overflow: hidden;
  padding: 0.4rem;
  box-sizing: border-box;
  background:
    linear-gradient(
      45deg,
      rgba(148, 163, 184, 0.035) 25%,
      transparent 25%,
      transparent 75%,
      rgba(148, 163, 184, 0.035) 75%
    ),
    var(--bg-secondary);
  background-size: 18px 18px;
}

.preview-stage img,
.preview-stage video {
  display: block;
  width: 100%;
  height: 9.2rem;
  max-width: 100%;
  border-radius: 0.5rem;
  object-fit: contain;
  background: var(--bg-secondary);
}

.preview-stage video {
  background: #000;
}

.media-type-badge {
  position: absolute;
  top: 0.55rem;
  left: 0.55rem;
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  padding: 0.28rem 0.48rem;
  border: 1px solid rgba(124, 58, 237, 0.2);
  border-radius: 999px;
  background: color-mix(
    in srgb,
    var(--bg-primary) 88%,
    transparent
  );
  color: #7c3aed;
  font-size: 0.75rem;
  font-weight: 800;
  backdrop-filter: blur(4px);
}

.media-skeleton {
  min-height: 12.6rem;
  background:
    linear-gradient(
      90deg,
      var(--bg-primary) 20%,
      var(--border-light) 45%,
      var(--bg-primary) 70%
    );
  background-size: 220% 100%;
  animation: shimmer 1.25s ease-in-out infinite;
}

.open-btn {
  display: inline-flex;
  width: 100%;
  min-height: 2.65rem;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  flex-shrink: 0;
  padding: 0.55rem 0.65rem;
  border: 0;
  border-top: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: #ff4444;
  font: inherit;
  font-size: 0.875rem;
  font-weight: 800;
  cursor: pointer;
  transition:
    background 0.18s ease,
    color 0.18s ease;
}

.open-btn:hover {
  background: rgba(255, 68, 68, 0.07);
}

.open-btn:focus-visible {
  outline: 3px solid rgba(255, 68, 68, 0.25);
  outline-offset: -3px;
}

.media-error {
  display: flex;
  min-height: 12.6rem;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  color: var(--text-secondary);
  font-size: 0.8125rem;
  text-align: center;
}

@keyframes shimmer {
  from {
    background-position: 100% 0;
  }

  to {
    background-position: -100% 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .media-skeleton {
    animation: none;
  }

  .open-btn {
    transition: none;
  }
}

@media (max-width: 520px) {
  .preview-stage {
    min-height: 12rem;
  }

  .preview-stage img,
  .preview-stage video {
    height: 11.2rem;
  }
}
</style>

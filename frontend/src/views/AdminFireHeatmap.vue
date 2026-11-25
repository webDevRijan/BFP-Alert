<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="page" :class="{ 'compact-ui': compactLayout, 'reduce-motion-ui': reducedMotion }">
      <PageHeaderBar :title="title" :theme="theme" :toggle-sidebar="toggleSidebar" :toggle-theme="toggleTheme" />
      <main class="content"><FireHeatmap admin /></main>
    </div>
  </AdminLayout>
</template>
<script setup>
import { computed } from 'vue';
import AdminLayout from '../layouts/AdminLayout.vue';
import PageHeaderBar from '../components/PageHeaderBar.vue';
import FireHeatmap from '../components/FireHeatmap.vue';
import { useTheme } from '../composables/useTheme';
import { useI18n } from '../composables/useI18n';
import '../styles/bfpTypography.css';
const { theme, toggleTheme, compactLayout, reducedMotion } = useTheme();
const { t } = useI18n({ en: { title: 'Fire Heatmap' }, fil: { title: 'Heatmap ng Sunog' } });
const title = computed(() => t('title'));
</script>
<style scoped>
.page { width:100%; min-height:100%; min-width:0; overflow-x:clip; font-size:var(--bfp-font-body); background:var(--bg-primary); color:var(--text-primary); }
.content { box-sizing:border-box; width:min(1480px,100%); margin:0 auto; padding:1rem clamp(.78rem,2vw,1.3rem) 1.7rem; }
.compact-ui .content { padding-top:.7rem; }
</style>

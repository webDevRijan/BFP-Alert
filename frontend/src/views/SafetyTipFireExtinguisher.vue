<template>
  <SafetyTipArticle :tip="tip" />
</template>

<script setup>
import SafetyTipArticle from "../components/SafetyTipArticle.vue";
import { getSafetyTip } from "../data/safetyTips";

const tip = getSafetyTip(3);
</script>

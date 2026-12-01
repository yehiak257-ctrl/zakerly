<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { state } from '../store'
import { t } from '../i18n'
const used = computed(() => state.history.filter(h => h.delta < 0).reduce((a, h) => a - h.delta, 0))
const last = computed(() => (state.history.find(h => h.delta > 50) || {}).delta || 0)
</script>
<template>
  <div class="row between"><div><h1>{{ t('usage.title') }}</h1><p class="sub">{{ t('usage.sub') }}</p></div><RouterLink to="/buy" class="btn">{{ t('usage.buy') }}</RouterLink></div>
  <div class="grid3">
    <div class="card"><p class="sub m0">{{ t('usage.balance') }}</p><b class="stat">{{ state.credits }}</b></div>
    <div class="card"><p class="sub m0">{{ t('usage.used') }}</p><b class="stat">{{ used }}</b></div>
    <div class="card"><p class="sub m0">{{ t('usage.last') }}</p><b class="stat">{{ last }}</b></div>
  </div>
  <div class="card">
    <div v-for="(h, i) in state.history" :key="i" class="hrow">
      <span class="when">{{ h.when }}</span><span class="grow">{{ h.title }}</span>
      <b :class="h.delta < 0 ? 'neg' : 'pos'" dir="ltr">{{ h.delta > 0 ? '+' : '' }}{{ h.delta }}</b>
    </div>
  </div>
</template>

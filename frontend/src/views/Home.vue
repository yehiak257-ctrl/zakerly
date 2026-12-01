<script setup>
import { RouterLink } from 'vue-router'
import { onMounted } from 'vue'
import { state, loadSubjects } from '../store'
import { t } from '../i18n'
onMounted(loadSubjects)
</script>
<template>
  <h1>{{ t('home.hello', { name: state.user.name }) }}</h1>
  <p class="sub">{{ t('home.sub') }}</p>
  <div class="card hero">
    <div><h2>{{ t('home.askTitle') }}</h2><p>{{ t('home.askText') }}</p></div>
    <RouterLink to="/chat" class="btn gold">{{ t('home.askBtn') }}</RouterLink>
  </div>
  <div class="grid3">
    <div class="card"><p class="sub m0">{{ t('home.files') }}</p><b class="stat">{{ state.subjects.reduce((n, s) => n + s.documents_count, 0) }}</b></div>
    <div class="card"><p class="sub m0">{{ t('home.subjects') }}</p><b class="stat">{{ state.subjects.length }}</b></div>
    <div class="card"><p class="sub m0">{{ t('home.weekQ') }}</p><b class="stat">0</b></div>
  </div>
  <h3>{{ t('home.mySubjects') }}</h3>
  <div class="grid3">
    <div v-for="s in state.subjects" :key="s.id" class="card">
      <b>{{ s.name }}</b><p class="sub small">{{ t('home.filesCount', { n: s.documents_count }) }}</p>
    </div>
  </div>
</template>

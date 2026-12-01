<script setup>
import { RouterLink } from 'vue-router'
import Logo from '../components/Logo.vue'
import { t } from '../i18n'
</script>
<template>
  <div class="center-page">
    <div class="card auth">
      <Logo :size="56" />
      <h1 class="big">404</h1>
      <p class="sub">{{ t('404.text') }}</p>
      <RouterLink to="/" class="btn block">{{ t('404.back') }}</RouterLink>
    </div>
  </div>
</template>

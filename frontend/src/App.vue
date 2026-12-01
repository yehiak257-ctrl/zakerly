<script setup>
import { onMounted } from 'vue'
import { computed } from 'vue'
import { RouterLink, RouterView, useRouter, useRoute } from 'vue-router'
import Logo from './components/Logo.vue'
import Icon from './components/Icon.vue'
import { state, toggleTheme, LOW, loadMe, loadPlans, logout } from './store'
import { t, toggleLang } from './i18n'
const router = useRouter()
const route = useRoute()
const adminTab = computed(() => route.query.tab || 'overview')
const adminNav = [
  { tab: 'overview', label: 'admin.overview', icon: 'home' },
  { tab: 'payments', label: 'admin.payments', icon: 'coin' },
  { tab: 'users', label: 'admin.users', icon: 'files' },
  { tab: 'reports', label: 'admin.reports', icon: 'star' },
]
onMounted(() => {
  if (state.token) {
    loadMe().catch(() => {})
    loadPlans().then(() => {
      if (state.isAdmin && !router.currentRoute.value.path.startsWith('/admin')) router.push('/admin')
    }).catch(() => {})
  }
})
async function doLogout() { await logout(); router.push('/login') }
const nav = [
  { to: '/', label: 'nav.home', icon: 'home' },
  { to: '/files', label: 'nav.files', icon: 'files' },
  { to: '/chat', label: 'nav.chat', icon: 'chat' },
  { to: '/exam', label: 'nav.exam', icon: 'exam' },
  { to: '/buy', label: 'nav.plan', icon: 'star' },
  { to: '/usage', label: 'nav.usage', icon: 'coin' },
]
</script>
<template>
  <RouterView v-if="$route.meta.bare" />
  <template v-else-if="state.isAdmin">
  <aside class="side">
    <div class="brand"><Logo :size="44" /><b>{{ t('brand') }}</b></div>
    <span class="badge adminbadge">{{ t('nav.admin') }}</span>
    <RouterLink v-for="n in adminNav" :key="n.tab" :to="'/admin?tab=' + n.tab" class="nav" :class="{ on: adminTab === n.tab }">
      <Icon :name="n.icon" />{{ t(n.label) }}
    </RouterLink>
    <button class="nav plain" @click="toggleTheme">
      <Icon :name="state.theme === 'dark' ? 'sun' : 'moon'" />{{ state.theme === 'dark' ? t('theme.light') : t('theme.dark') }}
    </button>
    <button class="nav plain" style="margin-top:0" @click="toggleLang"><Icon name="globe" />{{ t('lang.switch') }}</button>
    <button class="nav plain" style="margin-top:0" @click="doLogout"><Icon name="logout" />{{ t('logout') }}</button>
  </aside>
  <main class="main"><RouterView /></main>
  </template>
  <template v-else>
  <aside class="side">
    <div class="brand"><Logo :size="44" /><b>{{ t('brand') }}</b></div>
    <RouterLink v-for="n in nav" :key="n.to" :to="n.to" class="nav" active-class="" exact-active-class="on">
      <Icon :name="n.icon" />{{ t(n.label) }}
    </RouterLink>
    <button class="nav plain" @click="toggleTheme">
      <Icon :name="state.theme === 'dark' ? 'sun' : 'moon'" />{{ state.theme === 'dark' ? t('theme.light') : t('theme.dark') }}
    </button>
    <button class="nav plain" style="margin-top:0" @click="toggleLang"><Icon name="globe" />{{ t('lang.switch') }}</button>
    <button class="nav plain" style="margin-top:0" @click="doLogout"><Icon name="logout" />{{ t('logout') }}</button>
    <div class="user">
      <div class="av">{{ state.user.name?.[0] }}</div>
      <div>{{ state.user.name }}<br><small>{{ state.user.email }}</small></div>
    </div>
  </aside>
  <main class="main">
    <RouterLink v-if="false" to="/buy" class="pill" :class="{ low: state.credits <= LOW }">
      {{ t('credits.label') }} <b>{{ state.credits }} {{ t('credits.q') }}</b> <span>{{ t('credits.buy') }}</span>
    </RouterLink>
    <RouterView />
  </main>
  </template>
</template>

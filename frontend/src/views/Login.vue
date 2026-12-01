<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import Logo from '../components/Logo.vue'
import { login, loadPlans } from '../store'
import { t } from '../i18n'

const router = useRouter()
const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

async function submit() {
  error.value = ''
  loading.value = true
  try {
    await login(email.value, password.value)
    await loadPlans()
    router.push('/')
  } catch (e) {
    error.value = e.data?.message || t('login.error')
  } finally {
    loading.value = false
  }
}
</script>
<template>
  <div class="center-page">
    <form class="card auth" @submit.prevent="submit">
      <Logo :size="56" />
      <h2>{{ t('login.title') }}</h2>
      <input v-model="email" type="email" :placeholder="t('login.email')" required>
      <input v-model="password" type="password" :placeholder="t('login.password')" required>
      <p v-if="error" class="err">{{ error }}</p>
      <button class="btn block" :disabled="loading">{{ loading ? t('login.loading') : t('login.submit') }}</button>
      <router-link to="/register">{{ t('login.noaccount') }}</router-link>
    </form>
  </div>
</template>

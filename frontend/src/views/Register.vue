<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import Logo from '../components/Logo.vue'
import { register, loadPlans } from '../store'
import { t } from '../i18n'

const router = useRouter()
const name = ref('')
const email = ref('')
const password = ref('')
const confirmation = ref('')
const error = ref('')
const loading = ref(false)

async function submit() {
  error.value = ''
  if (password.value !== confirmation.value) {
    error.value = t('register.mismatch')
    return
  }
  loading.value = true
  try {
    await register(name.value, email.value, password.value, confirmation.value)
    await loadPlans()
    router.push('/')
  } catch (e) {
    if (e.data && e.data.errors) {
      const first = Object.values(e.data.errors)[0]
      error.value = first[0]
    } else {
      error.value = (e.data && e.data.message) || t('login.error')
    }
  } finally {
    loading.value = false
  }
}
</script>
<template>
  <div class="center-page">
    <form class="card auth" @submit.prevent="submit">
      <Logo :size="56" />
      <h2>{{ t('register.title') }}</h2>
      <input v-model="name" type="text" :placeholder="t('register.name')" required>
      <input v-model="email" type="email" :placeholder="t('login.email')" required>
      <input v-model="password" type="password" :placeholder="t('login.password')" required minlength="8">
      <input v-model="confirmation" type="password" :placeholder="t('register.confirm')" required minlength="8">
      <p v-if="error" class="err">{{ error }}</p>
      <button class="btn block" :disabled="loading">{{ loading ? t('register.loading') : t('register.submit') }}</button>
      <router-link to="/login">{{ t('register.have') }}</router-link>
    </form>
  </div>
</template>

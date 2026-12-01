<script setup>
import { ref, onMounted } from 'vue'
import { api } from '../api'
import { loadPlans } from '../store'
import { t, i18n } from '../i18n'

const info = ref(null)
const requests = ref([])
const plan = ref('')
const method = ref('vodafone_cash')
const reference = ref('')
const screenshot = ref(null)
const error = ref('')
const done = ref('')
const sending = ref(false)

function money(n) {
  return n.toLocaleString(i18n.lang === 'ar' ? 'ar-EG' : 'en-US')
}

function dateText(value) {
  return new Date(value).toLocaleDateString(i18n.lang === 'ar' ? 'ar-EG' : 'en-US')
}

async function load() {
  info.value = await loadPlans()
  if (!plan.value && info.value.plans.length) plan.value = info.value.plans[0].key
  const res = await api('/payment-requests')
  requests.value = res.data
}

function pickFile(event) {
  screenshot.value = event.target.files[0]
}

function hasPending() {
  for (const request of requests.value) {
    if (request.status === 'pending') return true
  }
  return false
}

function methodNumber() {
  if (method.value === 'vodafone_cash') return info.value.vodafone_cash
  return info.value.instapay
}

function planPrice() {
  for (const item of info.value.plans) {
    if (item.key === plan.value) return item.price
  }
  return 0
}

async function send() {
  error.value = ''
  done.value = ''
  if (!reference.value.trim() || !screenshot.value) {
    error.value = t('buy.fillAll')
    return
  }
  sending.value = true
  const form = new FormData()
  form.append('plan', plan.value)
  form.append('method', method.value)
  form.append('reference', reference.value.trim())
  form.append('screenshot', screenshot.value)
  try {
    await api('/payment-requests', { method: 'POST', body: form })
    done.value = t('buy.sent')
    reference.value = ''
    screenshot.value = null
    await load()
  } catch (e) {
    error.value = e.data?.message || t('buy.fail')
  } finally {
    sending.value = false
  }
}

onMounted(load)
</script>

<template>
  <div v-if="info">
    <h1>{{ t('buy.title') }}</h1>
    <p class="sub">{{ t('buy.sub') }}</p>

    <div v-if="info.subscribed" class="card okbox">
      {{ t('buy.active') }} {{ dateText(info.ends_at) }}
    </div>

    <div class="grid3 packs">
      <div v-for="p in info.plans" :key="p.key" class="card pack" :class="{ pop: plan === p.key }" @click="plan = p.key">
        <b class="n">{{ money(p.price) }}</b>
        <p class="sub m0">{{ t('buy.currency') }}</p>
        <div class="price">{{ t('plan.' + p.key) }}</div>
        <p class="sub small">{{ p.days }} {{ t('buy.days') }}</p>
      </div>
    </div>

    <div class="card payform">
      <h3 class="m0">{{ t('buy.how') }}</h3>
      <label class="opt pick"><input type="radio" value="vodafone_cash" v-model="method"> <span>{{ t('buy.vodafone') }}</span></label>
      <label class="opt pick"><input type="radio" value="instapay" v-model="method"> <span>{{ t('buy.instapay') }}</span></label>

      <div class="qbox">
        <p class="txt m0">{{ t('buy.transfer') }} <b>{{ money(planPrice()) }} {{ t('buy.currency') }}</b> {{ t('buy.to') }}</p>
        <div class="number">{{ methodNumber() }}</div>
      </div>

      <input v-model="reference" class="field" :placeholder="t('buy.reference')" maxlength="100">
      <label class="field filepick">
        <input type="file" accept="image/*" hidden @change="pickFile">
        {{ screenshot ? screenshot.name : t('buy.screenshot') }}
      </label>

      <p v-if="error" class="err m0">{{ error }}</p>
      <p v-if="done" class="ok m0">{{ done }}</p>
      <p v-if="hasPending()" class="sub m0">{{ t('buy.pendingNote') }}</p>
      <button class="btn" :disabled="sending || hasPending()" @click="send">{{ sending ? t('buy.sending') : t('buy.submit') }}</button>
    </div>

    <h3>{{ t('buy.history') }}</h3>
    <p v-if="!requests.length" class="sub">{{ t('buy.noRequests') }}</p>
    <div v-else class="card">
      <div v-for="r in requests" :key="r.id" class="frow">
        <div class="grow">
          <b>{{ t('plan.' + r.plan) }}</b> · {{ money(r.amount) }} {{ t('buy.currency') }}<br>
          <small class="sub">{{ dateText(r.created_at) }}</small>
          <small v-if="r.reject_reason" class="err"> · {{ r.reject_reason }}</small>
        </div>
        <span class="badge" :class="r.status">{{ t('status.' + r.status) }}</span>
      </div>
    </div>
  </div>
</template>

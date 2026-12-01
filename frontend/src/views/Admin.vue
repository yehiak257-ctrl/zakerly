<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { watch } from 'vue'
import { api, BASE, getToken } from '../api'
import { state, loadPlans } from '../store'
import { t, i18n } from '../i18n'

const router = useRouter()
const route = useRoute()
const report = ref(null)
const tab = ref('overview')
const stats = ref(null)
const payments = ref([])
const filter = ref('pending')
const users = ref([])
const search = ref('')
const error = ref('')
const imageUrl = ref('')
const rejectingId = ref(null)
const rejectReason = ref('')

function money(n) {
  return n.toLocaleString(i18n.lang === 'ar' ? 'ar-EG' : 'en-US')
}

function dateText(value) {
  return new Date(value).toLocaleDateString(i18n.lang === 'ar' ? 'ar-EG' : 'en-US')
}

async function loadStats() {
  const res = await api('/admin/stats')
  stats.value = res.data
}

async function loadPayments() {
  let path = '/admin/payment-requests'
  if (filter.value !== 'all') path = path + '?status=' + filter.value
  const res = await api(path)
  payments.value = res.data
}

async function loadUsers() {
  const res = await api('/admin/users?search=' + encodeURIComponent(search.value))
  users.value = res.data
}

async function loadReport() {
  const res = await api('/admin/reports')
  report.value = res.data
}

function maxOf(list, key) {
  let max = 1
  for (const item of list) {
    if (item[key] > max) max = item[key]
  }
  return max
}

function barWidth(value, max) {
  return Math.round(value * 100 / max) + '%'
}

async function openTab(name) {
  tab.value = name
  error.value = ''
  if (name === 'overview') await loadStats()
  if (name === 'payments') await loadPayments()
  if (name === 'users') await loadUsers()
  if (name === 'reports') await loadReport()
}

async function showScreenshot(request) {
  const response = await fetch(BASE + '/admin/payment-requests/' + request.id + '/screenshot', {
    headers: { Authorization: 'Bearer ' + getToken() },
  })
  const blob = await response.blob()
  imageUrl.value = URL.createObjectURL(blob)
}

function closeImage() {
  URL.revokeObjectURL(imageUrl.value)
  imageUrl.value = ''
}

async function approve(request) {
  error.value = ''
  try {
    await api('/admin/payment-requests/' + request.id + '/approve', { method: 'POST' })
    await loadPayments()
  } catch (e) {
    error.value = e.data?.message || t('admin.fail')
  }
}

function startReject(request) {
  rejectingId.value = request.id
  rejectReason.value = ''
}

async function confirmReject() {
  error.value = ''
  if (!rejectReason.value.trim()) {
    error.value = t('admin.reasonNeeded')
    return
  }
  try {
    await api('/admin/payment-requests/' + rejectingId.value + '/reject', {
      method: 'POST',
      body: JSON.stringify({ reason: rejectReason.value.trim() }),
    })
    rejectingId.value = null
    await loadPayments()
  } catch (e) {
    error.value = e.data?.message || t('admin.fail')
  }
}

async function grant(user, plan) {
  error.value = ''
  try {
    await api('/admin/users/' + user.id + '/subscription', {
      method: 'POST',
      body: JSON.stringify({ plan: plan }),
    })
    await loadUsers()
  } catch (e) {
    error.value = e.data?.message || t('admin.fail')
  }
}

async function revoke(user) {
  error.value = ''
  try {
    await api('/admin/users/' + user.id + '/subscription', { method: 'DELETE' })
    await loadUsers()
  } catch (e) {
    error.value = e.data?.message || t('admin.fail')
  }
}

onMounted(async () => {
  await loadPlans()
  if (!state.isAdmin) {
    router.push('/')
    return
  }
  await openTab(route.query.tab || 'overview')
})

watch(() => route.query.tab, async tabName => {
  if (state.isAdmin) await openTab(tabName || 'overview')
})
</script>

<template>
  <div v-if="state.isAdmin">
    <h1>{{ t('admin.' + tab) }}</h1>

    <p v-if="error" class="err">{{ error }}</p>

    <div v-if="tab === 'overview' && stats" class="grid3">
      <div class="card"><div class="sub m0">{{ t('admin.users') }}</div><div class="stat">{{ money(stats.users) }}</div><small class="sub">+{{ stats.new_users_week }} {{ t('admin.thisWeek') }}</small></div>
      <div class="card"><div class="sub m0">{{ t('admin.documents') }}</div><div class="stat">{{ money(stats.documents) }}</div></div>
      <div class="card"><div class="sub m0">{{ t('admin.subscribers') }}</div><div class="stat">{{ money(stats.active_subscribers) }}</div></div>
      <div class="card"><div class="sub m0">{{ t('admin.pending') }}</div><div class="stat">{{ money(stats.pending_payments) }}</div></div>
      <div class="card"><div class="sub m0">{{ t('admin.revenueMonth') }}</div><div class="stat">{{ money(stats.revenue_month) }}</div><small class="sub">{{ t('buy.currency') }}</small></div>
      <div class="card"><div class="sub m0">{{ t('admin.revenueTotal') }}</div><div class="stat">{{ money(stats.revenue_total) }}</div><small class="sub">{{ t('buy.currency') }}</small></div>
    </div>

    <div v-if="tab === 'reports' && report">
      <div class="grid3">
        <div class="card"><div class="sub m0">{{ t('admin.conversion') }}</div><div class="stat">{{ report.conversion_percent }}%</div><small class="sub">{{ report.ever_subscribed }} / {{ report.total_users }}</small></div>
        <div class="card"><div class="sub m0">{{ t('admin.rejected') }}</div><div class="stat">{{ report.rejected }}</div></div>
      </div>
      <h3>{{ t('admin.byPlan') }}</h3>
      <div class="card">
        <p v-if="!report.plans.length" class="sub">{{ t('admin.noSales') }}</p>
        <div v-for="p in report.plans" :key="p.plan" class="frow">
          <div class="grow">
            <b>{{ t('plan.' + p.plan) }}</b><br>
            <small class="sub">{{ t('admin.sales') }}: {{ p.sales }} · {{ t('admin.active') }}: {{ p.active }} · {{ money(p.revenue) }} {{ t('buy.currency') }}</small>
            <div class="bar"><div class="barfill" :style="{ width: barWidth(p.revenue, maxOf(report.plans, 'revenue')) }"></div></div>
          </div>
        </div>
      </div>
      <h3>{{ t('admin.daily') }}</h3>
      <div class="card">
        <div class="chart">
          <div v-for="d in report.daily" :key="d.date" class="col" :title="d.date + ': ' + d.revenue + ' / ' + d.signups">
            <div class="colbar" :style="{ height: barWidth(d.revenue, maxOf(report.daily, 'revenue')) }"></div>
          </div>
        </div>
        <small class="sub">{{ t('admin.dailyNote') }}</small>
      </div>
    </div>

    <div v-if="tab === 'payments'">
      <div class="row">
        <button class="btn sm ghost" :class="{ on: filter === 'pending' }" @click="filter = 'pending'; loadPayments()">{{ t('status.pending') }}</button>
        <button class="btn sm ghost" :class="{ on: filter === 'approved' }" @click="filter = 'approved'; loadPayments()">{{ t('status.approved') }}</button>
        <button class="btn sm ghost" :class="{ on: filter === 'rejected' }" @click="filter = 'rejected'; loadPayments()">{{ t('status.rejected') }}</button>
        <button class="btn sm ghost" :class="{ on: filter === 'all' }" @click="filter = 'all'; loadPayments()">{{ t('admin.all') }}</button>
      </div>
      <p v-if="!payments.length" class="sub">{{ t('admin.noPayments') }}</p>
      <div v-else class="card">
        <div v-for="p in payments" :key="p.id" class="frow">
          <div class="grow">
            <b>{{ p.user_name }}</b> <small class="sub">{{ p.user_email }}</small><br>
            {{ t('plan.' + p.plan) }} · {{ money(p.amount) }} {{ t('buy.currency') }} · {{ t('method.' + p.method) }}<br>
            <small class="sub">{{ t('admin.ref') }} {{ p.reference }} · {{ dateText(p.created_at) }}</small>
          </div>
          <span class="badge" :class="p.status">{{ t('status.' + p.status) }}</span>
          <button class="btn sm ghost" @click="showScreenshot(p)">{{ t('admin.screenshot') }}</button>
          <template v-if="p.status === 'pending'">
            <button class="btn sm" @click="approve(p)">{{ t('admin.approve') }}</button>
            <button class="btn sm ghost" @click="startReject(p)">{{ t('admin.reject') }}</button>
          </template>
        </div>
      </div>
    </div>

    <div v-if="tab === 'users'">
      <div class="row">
        <input v-model="search" class="field" :placeholder="t('admin.search')" @keyup.enter="loadUsers">
        <button class="btn sm" @click="loadUsers">{{ t('admin.searchBtn') }}</button>
      </div>
      <div class="card">
        <div v-for="u in users" :key="u.id" class="frow">
          <div class="grow">
            <b>{{ u.name }}</b><br>
            <small class="sub">{{ u.email }} · {{ u.subjects_count }} {{ t('admin.subjects') }} · {{ dateText(u.created_at) }}</small>
          </div>
          <span v-if="u.subscribed" class="ok">● {{ t('admin.until') }} {{ dateText(u.ends_at) }}</span>
          <span v-else class="sub">{{ t('admin.free') }}</span>
          <button class="btn sm" @click="grant(u, 'monthly')">{{ t('admin.grantMonthly') }}</button>
          <button v-if="u.subscribed" class="btn sm ghost" @click="revoke(u)">{{ t('admin.revoke') }}</button>
        </div>
      </div>
    </div>

    <div v-if="imageUrl" class="modal-bg" @click.self="closeImage">
      <div class="modal wide card">
        <div class="row between">
          <h3 class="m0">{{ t('admin.screenshot') }}</h3>
          <button class="btn sm ghost" @click="closeImage">{{ t('pack.close') }}</button>
        </div>
        <img :src="imageUrl" class="shot">
      </div>
    </div>

    <div v-if="rejectingId" class="modal-bg" @click.self="rejectingId = null">
      <div class="modal card">
        <h3 class="m0">{{ t('admin.reject') }}</h3>
        <input v-model="rejectReason" class="field" :placeholder="t('admin.reason')" maxlength="255">
        <div class="row">
          <button class="btn" @click="confirmReject">{{ t('admin.reject') }}</button>
          <button class="btn ghost" @click="rejectingId = null">{{ t('files.cancel') }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

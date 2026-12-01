// حالة بسيطة ببيانات تجريبية. لاحقا هتتبدل بطلبات API لـ Laravel.
import { reactive, watch } from 'vue'
import { api, getToken, setToken } from './api'

export const state = reactive({
  token: getToken(),
  theme: localStorage.getItem('zakerly-theme') || 'light',
  credits: 0,
  isAdmin: false,
  user: { name: '', email: '' },
  subjects: [],
  files: [],
  history: [],
  packs: [
    { n: 50, price: 49, note: 'مناسبة للتجربة' },
    { n: 200, price: 149, note: 'الأكثر طلبا بين الطلاب', best: true },
    { n: 1000, price: 599, note: 'لموسم الامتحانات كله' },
  ],
})

watch(() => state.theme, t => {
  document.documentElement.dataset.theme = t
  localStorage.setItem('zakerly-theme', t)
}, { immediate: true })

export const toggleTheme = () => { state.theme = state.theme === 'dark' ? 'light' : 'dark' }
export const LOW = 5
export function spend(title, n = 1) {
  if (state.credits < n) return false
  state.credits -= n
  state.history.unshift({ when: 'الآن', title, delta: -n })
  return true
}
export function buy(pack) {
  state.credits += pack.n
  state.history.unshift({ when: 'الآن', title: `شراء باقة ${pack.n} سؤال`, delta: pack.n })
}

// ---- الـ auth الحقيقي (باقي البيانات لسه تجريبية) ----
export async function login(email, password) {
  const res = await api('/login', { method: 'POST', body: JSON.stringify({ email, password }) })
  setToken(res.token)
  state.token = res.token
  state.user = res.user.data ?? res.user
}

export async function register(name, email, password, confirmation) {
  const body = { name: name, email: email, password: password, password_confirmation: confirmation }
  const res = await api('/register', { method: 'POST', body: JSON.stringify(body) })
  setToken(res.token)
  state.token = res.token
  state.user = res.user.data ?? res.user
}

export async function loadMe() {
  const res = await api('/me')
  state.user = res.data ?? res.user ?? res
}

export async function logout() {
  try { await api('/logout', { method: 'POST' }) } catch (e) {}
  setToken(null)
  state.token = null
  state.isAdmin = false
}

// ---- المواد ----
export async function loadSubjects() {
  const res = await api('/subjects')
  state.subjects = res.data
}

export async function createSubject(name) {
  const res = await api('/subjects', { method: 'POST', body: JSON.stringify({ name }) })
  state.subjects.unshift(res.data)
  return res.data
}

export async function loadDocuments(subjectId) {
  const res = await api(`/subjects/${subjectId}/documents`)
  const subject = state.subjects.find(s => s.id === subjectId)
  state.files = res.data.map(d => ({ ...d, subject: subject?.name ?? '', type: (d.name.split('.').pop() || 'TXT').toUpperCase().slice(0, 3) }))
}

export async function loadPlans() {
  const res = await api('/plans')
  state.isAdmin = res.data.is_admin
  return res.data
}

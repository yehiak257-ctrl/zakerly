<script setup>
import { ref, reactive, watch as vwatch, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { state, loadSubjects, createSubject, loadDocuments } from '../store'
import { api } from '../api'
import Icon from '../components/Icon.vue'
import { t } from '../i18n'
const router = useRouter()
const over = ref(false)
const subjectId = ref(null)
const error = ref('')
const colors = { PDF: '#D9534F', TXT: '#4A90C2', DOC: '#2F6FB5' }
const timers = []


// بنسأل الـ backend كل ثانيتين عن حالة الملف لحد ما يبقى ready أو failed
function watch(file) {
  const t = setInterval(async () => {
    try {
      const res = await api(`/documents/${file.id}`)
      file.status = res.data.status
      if (['ready', 'failed'].includes(file.status)) clearInterval(t)
    } catch (e) {
      clearInterval(t)
    }
  }, 2000)
  timers.push(t)
}
onUnmounted(() => timers.forEach(clearInterval))

onMounted(async () => {
  await loadSubjects()
  if (state.subjects.length) subjectId.value = state.subjects[0].id
})
// أول ما المادة تتغير نجيب ملفاتها ونراقب اللي لسه بيتجهز
vwatch(subjectId, async id => {
  if (!id) return
  await loadDocuments(id)
  state.files.filter(f => !['ready', 'failed'].includes(f.status)).forEach(watch)
})

function askFile(file) {
  router.push({ path: '/chat', query: { subject: subjectId.value } })
}

async function retryFile(file) {
  error.value = ''
  try {
    const res = await api(`/documents/${file.id}/retry`, { method: 'POST' })
    file.status = res.data.status
    watch(file)
  } catch (e) {
    error.value = e.data?.message || t('files.connErr')
  }
}

const showForm = ref(false)
const newName = ref('')
const formError = ref('')
const saving = ref(false)

function openForm() {
  newName.value = ''
  formError.value = ''
  showForm.value = true
}

async function addSubject() {
  if (!newName.value.trim()) { formError.value = t('files.enterName'); return }
  saving.value = true
  formError.value = ''
  try {
    const s = await createSubject(newName.value.trim())
    subjectId.value = s.id
    showForm.value = false
  } catch (e) {
    // 422 من الـ Form Request: أول رسالة خطأ على حقل name
    formError.value = e.data?.errors?.name?.[0] || e.data?.message || t('files.createFail')
  } finally {
    saving.value = false
  }
}

async function add(fileList) {
  error.value = ''
  if (!subjectId.value) { error.value = t('files.createFirst'); return }
  const subject = state.subjects.find(s => s.id === subjectId.value)
  for (const f of fileList) {
    const ext = (f.name.split('.').pop() || 'TXT').toUpperCase().slice(0, 3)
    const form = new FormData()
    form.append('file', f)
    try {
      const res = await api(`/subjects/${subjectId.value}/documents`, { method: 'POST', body: form })
      const file = reactive({ id: res.data.id, name: f.name, subject: subject?.name ?? '', type: ext, status: res.data.status })
      state.files.unshift(file)
      watch(file)
    } catch (e) {
      error.value = t('files.uploadFail', { name: f.name }) + (e.data?.message || e.status || t('files.connErr'))
    }
  }
}
const onDrop = e => { over.value = false; add([...e.dataTransfer.files]) }
// نفرّغ الـ input بعد الاختيار علشان نقدر نرفع نفس الملف تاني
const onPick = e => {
  add([...e.target.files])
  e.target.value = ''
}
</script>
<template>
  <div class="row between">
    <div><h1>{{ t('files.title') }}</h1><p class="sub">{{ t('files.sub') }}</p></div>
    <button class="btn" @click="openForm">{{ t('files.new') }}</button>
  </div>
  <div class="upload-bar">
    <span>{{ t('files.subject') }}</span>
    <span v-if="!state.subjects.length" class="sub">{{ t('files.noSubjects') }}</span>
    <select v-else v-model="subjectId">
      <option v-for="s in state.subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
    </select>
  </div>
  <p v-if="error" class="err">{{ error }}</p>
  <label class="drop" :class="{ over }" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="onDrop">
    <input type="file" multiple hidden @change="onPick">
    <h3>{{ t('files.dropTitle') }}</h3>
    <p class="sub m0">{{ t('files.dropSub') }}</p>
  </label>
  <p v-if="!state.files.length" class="sub">{{ t('files.none') }}</p>
  <div v-else class="card">
    <div v-for="f in state.files" :key="f.id" class="frow">
      <div class="ic" :style="{ background: colors[f.type] || '#4A90C2' }">{{ f.type }}</div>
      <div class="grow"><b>{{ f.name }}</b><br><small class="sub">{{ f.subject }}</small></div>
      <button v-if="f.status === 'ready'" class="btn sm ask" @click="askFile(f)"><Icon name="chat" />{{ t('files.ask') }}</button>
      <span v-if="f.status === 'ready'" class="ok">● {{ t('files.ready') }}</span>
      <button v-if="f.status === 'failed'" class="btn sm ask" @click="retryFile(f)">{{ t('files.retry') }}</button>
      <span v-if="f.status === 'failed'" class="err">● {{ t('files.failed') }}</span>
      <span v-if="f.status !== 'ready' && f.status !== 'failed'" class="pr">◔ {{ t('files.' + f.status) }}</span>
    </div>
  </div>
  <div v-if="showForm" class="modal-bg" @click.self="showForm = false">
    <form class="modal card" @submit.prevent="addSubject">
      <h3 class="m0">{{ t('files.newTitle') }}</h3>
      <input v-model="newName" class="field" :placeholder="t('files.namePh')" maxlength="255" autofocus>
      <p v-if="formError" class="err m0">{{ formError }}</p>
      <div class="row">
        <button class="btn" :disabled="saving">{{ saving ? t('files.saving') : t('files.save') }}</button>
        <button type="button" class="btn ghost" @click="showForm = false">{{ t('files.cancel') }}</button>
      </div>
    </form>
  </div>
</template>

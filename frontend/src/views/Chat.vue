<script setup>
import { ref, reactive, nextTick, onMounted, watch } from 'vue'
import { state, loadSubjects, loadDocuments } from '../store'
import { api } from '../api'
import { useRouter, useRoute } from 'vue-router'
import { t } from '../i18n'

const text = ref('')
const box = ref(null)
const msgs = ref([])
const subjectId = ref(null)
const loading = ref(false)
const conversationId = ref(null) // null = محادثة جديدة لسه ما اتحفظتش
const showConfirm = ref(false)   // نافذة تأكيد المسح
// الرصيد متقفل مؤقتا لحد ما نعمل الـ credits في الـ backend

onMounted(async () => {
  await loadSubjects()
  const fromSubject = Number(route.query.subject)
  if (fromSubject) {
    subjectId.value = fromSubject
  } else if (state.subjects.length) {
    subjectId.value = state.subjects[0].id
  }
})

// لما المادة تتغير: نفتح آخر محادثة فيها لو موجودة
watch(subjectId, async id => {
  msgs.value = []
  conversationId.value = null
  if (!id) return
  const res = await api(`/subjects/${id}/conversations`)
  if (res.data.length > 0) {
    conversationId.value = res.data[0].id // الأحدث أول واحدة
  }
})

// لما المحادثة تتحدد نحمّل رسائلها
watch(conversationId, async id => {
  if (!id) return
  const res = await api(`/conversations/${id}/messages`)
  msgs.value = res.data.map(m => ({
    role: m.role === 'user' ? 'q' : 'a',
    text: m.content,
    sources: m.sources,
  }))
  await scroll()
})

// مسح المحادثة وبدء محادثة جديدة فاضية
async function deleteChat() {
  await api(`/conversations/${conversationId.value}`, { method: 'DELETE' })
  showConfirm.value = false
  conversationId.value = null
  msgs.value = []
}

const scroll = async () => { await nextTick(); box.value.scrollTop = box.value.scrollHeight }

async function send() {
  const q = text.value.trim()
  if (!q || !subjectId.value || loading.value) return
  msgs.value.push({ role: 'q', text: q })
  text.value = ''
  loading.value = true
  await scroll()
  try {
    const res = await api(`/subjects/${subjectId.value}/chat`, {
      method: 'POST',
      body: JSON.stringify({ question: q, conversation_id: conversationId.value }),
    })
    msgs.value.push({ role: 'a', text: res.data.answer, sources: res.data.sources })
    // أول سؤال في محادثة جديدة: نحفظ رقمها عشان الأسئلة الجاية تكمل عليها
    conversationId.value = res.data.conversation_id
  } catch (e) {
    msgs.value.push({ role: 'a', text: e.data?.errors?.question?.[0] || e.data?.message || t('chat.err') })
  } finally {
    loading.value = false
    await scroll()
  }
}

// ملخص الملف + الأسئلة المتوقعة
const router = useRouter()
const route = useRoute()
const showPack = ref(false)     // نافذة الملخص مفتوحة؟
const packDocs = ref([])        // ملفات المادة الجاهزة
const packFile = ref(null)      // الملف اللي المستخدم اختاره
const pack = ref(null)          // الملخص والأسئلة اللي جاية من الـ backend
const packLoading = ref(false)
const packError = ref('')
const shown = reactive({})      // الأسئلة اللي إجابتها ظاهرة: { 0: true, 3: true }

function goExam() {
  router.push({ path: '/exam', query: { subject: subjectId.value, file: packFile.value.id } })
}

async function openPackWindow() {
  showPack.value = true
  packFile.value = null
  pack.value = null
  packError.value = ''
  await loadDocuments(subjectId.value)
  packDocs.value = state.files.filter(f => f.status === 'ready')
  // لو في ملف واحد بس نفتحه على طول
  if (packDocs.value.length === 1) {
    await openPack(packDocs.value[0])
  }
}

async function openPack(file) {
  packFile.value = file
  pack.value = null
  packError.value = ''
  for (const key in shown) delete shown[key]
  packLoading.value = true
  try {
    // أول مرة الـ backend بيولده (ممكن ياخد وقت)، بعد كده بيرجعه جاهز
    const res = await api(`/documents/${file.id}/study-pack`, { method: 'POST' })
    pack.value = res.data
  } catch (e) {
    packError.value = e.data?.message || t('pack.fail')
  } finally {
    packLoading.value = false
  }
}

function backToList() {
  packFile.value = null
  pack.value = null
  packError.value = ''
}

function toggleAnswer(index) {
  shown[index] = !shown[index]
}
</script>
<template>
  <div class="chat">
    <div class="row between">
      <h1 class="m0">{{ t('chat.title') }}</h1>
      <div class="row">
        <select class="sel" v-model="subjectId">
          <option v-for="s in state.subjects" :key="s.id" :value="s.id">{{ t('chat.subject', { name: s.name }) }}</option>
        </select>
        <button v-if="subjectId" class="btn ghost" @click="openPackWindow">{{ t('pack.open') }}</button>
        <button v-if="conversationId" class="btn danger" @click="showConfirm = true">{{ t('chat.delete') }}</button>
      </div>
    </div>
    <div class="msgs" ref="box">
      <div v-for="(m, i) in msgs" :key="i" :class="m.role === 'q' ? 'q' : 'a'">
        <div class="txt">{{ m.text }}</div>
      </div>
    </div>
    <form class="in" @submit.prevent="send">
      <input v-model="text" :disabled="loading" :placeholder="t('chat.ph')">
      <button class="btn" :disabled="loading || !subjectId">{{ loading ? t('chat.thinking') : t('chat.send') }}</button>
    </form>

    <div v-if="showConfirm" class="modal-bg" @click.self="showConfirm = false">
      <div class="modal card">
        <h3 class="m0">{{ t('chat.deleteTitle') }}</h3>
        <p class="sub m0">{{ t('chat.deleteText') }}</p>
        <div class="row">
          <button class="btn danger" @click="deleteChat">{{ t('chat.delete') }}</button>
          <button class="btn ghost" @click="showConfirm = false">{{ t('files.cancel') }}</button>
        </div>
      </div>
    </div>

    <div v-if="showPack" class="modal-bg" @click.self="showPack = false">
      <div class="modal wide card">
        <div class="row between">
          <h3 class="m0">{{ packFile ? packFile.name : t('pack.open') }}</h3>
          <div class="row">
            <button v-if="packFile" class="btn sm" @click="goExam">{{ t('exam.start') }}</button>
            <button v-if="packFile && packDocs.length > 1" class="btn sm ghost" @click="backToList">{{ t('pack.back') }}</button>
            <button class="btn sm ghost" @click="showPack = false">{{ t('pack.close') }}</button>
          </div>
        </div>

        <p v-if="!packDocs.length" class="sub">{{ t('pack.noFiles') }}</p>

        <div v-if="!packFile">
          <button v-for="f in packDocs" :key="f.id" class="btn ghost block filebtn" @click="openPack(f)">{{ f.name }}</button>
        </div>

        <p v-if="packLoading" class="sub">{{ t('pack.loading') }}</p>
        <p v-if="packError" class="err">{{ packError }}</p>

        <div v-if="pack" class="pack">
          <h4>{{ t('pack.summary') }}</h4>
          <p class="txt">{{ pack.summary }}</p>
          <h4>{{ t('pack.questions') }}</h4>
          <div v-for="(q, i) in pack.questions" :key="i" class="qbox">
            <div class="qtype">{{ t('pack.' + q.type) }}</div>
            <p class="txt"><b>{{ i + 1 }}. {{ q.question }}</b></p>
            <div v-if="q.type === 'mcq'">
              <div v-for="option in q.options" :key="option" class="opt" :class="{ right: shown[i] && option === q.answer }">{{ option }}</div>
            </div>
            <button class="btn sm ghost" @click="toggleAnswer(i)">{{ shown[i] ? t('pack.hide') : t('pack.show') }}</button>
            <div v-if="shown[i]" class="ans">
              <p v-if="q.type === 'true_false'" class="txt"><b>{{ q.answer === 'true' ? t('pack.true') : t('pack.false') }}</b></p>
              <p v-if="q.type === 'essay'" class="txt">{{ q.answer }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
<style scoped>
.txt{white-space:pre-line;unicode-bidi:plaintext;text-align:start}
.row{display:flex;gap:10px;align-items:center}
.danger{background:#D9534F;color:#fff;border:0}
</style>

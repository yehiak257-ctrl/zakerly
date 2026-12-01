<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import { api } from '../api'
import { t } from '../i18n'

const props = defineProps({ file: Object })
const emit = defineEmits(['close'])

const loading = ref(true)
const error = ref('')
const limitReached = ref(false)
const exam = ref(null)
const result = ref(null)
const answers = reactive({})
const secondsLeft = ref(0)
const submitting = ref(false)
const generating = ref(false)
const generated = ref('')
let timer = null

const timeText = computed(() => {
  const minutes = Math.floor(secondsLeft.value / 60)
  const seconds = secondsLeft.value % 60
  return minutes + ':' + String(seconds).padStart(2, '0')
})

async function startExam() {
  loading.value = true
  error.value = ''
  limitReached.value = false
  result.value = null
  generated.value = ''
  for (const key in answers) delete answers[key]
  try {
    const res = await api(`/documents/${props.file.id}/exams`, { method: 'POST' })
    exam.value = res.data
    startTimer()
  } catch (e) {
    if (e.status === 402) {
      limitReached.value = true
    } else {
      error.value = e.data?.message || t('exam.fail')
    }
  } finally {
    loading.value = false
  }
}

function startTimer() {
  clearInterval(timer)
  const endTime = new Date(exam.value.expires_at).getTime()
  secondsLeft.value = Math.max(0, Math.floor((endTime - Date.now()) / 1000))
  timer = setInterval(() => {
    secondsLeft.value = secondsLeft.value - 1
    if (secondsLeft.value <= 0) {
      clearInterval(timer)
      submitExam()
    }
  }, 1000)
}

async function submitExam() {
  if (submitting.value || !exam.value) return
  submitting.value = true
  error.value = ''
  clearInterval(timer)
  const list = []
  for (const question of exam.value.questions) {
    list.push({ id: question.id, answer: answers[question.id] || '' })
  }
  try {
    const res = await api(`/exams/${exam.value.id}/submit`, {
      method: 'POST',
      body: JSON.stringify({ answers: list }),
    })
    result.value = res.data
    exam.value = null
  } catch (e) {
    error.value = e.data?.message || t('exam.submitFail')
    startTimer()
  } finally {
    submitting.value = false
  }
}

async function newBank() {
  generating.value = true
  generated.value = ''
  error.value = ''
  try {
    const res = await api(`/documents/${props.file.id}/exam-bank`, { method: 'POST' })
    generated.value = t('exam.generated', { n: res.data.added })
  } catch (e) {
    error.value = e.data?.message || t('exam.fail')
  } finally {
    generating.value = false
  }
}

function goBuy() {
  window.location.hash = '#/buy'
}

onMounted(startExam)
onUnmounted(() => clearInterval(timer))
</script>

<template>
  <div>
    <div class="card">
      <div class="row between">
        <h3 class="m0">{{ file.name }}</h3>
        <div class="row">
          <span v-if="exam" class="timer">{{ timeText }}</span>
          <button class="btn sm ghost" @click="emit('close')">{{ t('pack.back') }}</button>
        </div>
      </div>

      <p v-if="loading" class="sub">{{ t('exam.loading') }}</p>
      <p v-if="error" class="err">{{ error }}</p>

      <div v-if="limitReached" class="qbox">
        <p class="txt"><b>{{ t('exam.limitTitle') }}</b></p>
        <p class="txt">{{ t('exam.limitText') }}</p>
        <button class="btn gold" @click="goBuy">{{ t('exam.upgrade') }}</button>
      </div>

      <div v-if="exam" class="pack">
        <div v-for="(q, i) in exam.questions" :key="q.id" class="qbox">
          <div class="qtype">{{ t('pack.' + q.type) }}</div>
          <p class="txt"><b>{{ i + 1 }}. {{ q.question }}</b></p>

          <label v-if="q.type === 'mcq'" v-for="option in q.options" :key="option" class="opt pick">
            <input type="radio" :name="'q' + q.id" :value="option" v-model="answers[q.id]">
            <span class="txt">{{ option }}</span>
          </label>

          <div v-if="q.type === 'true_false'" class="row">
            <label class="opt pick"><input type="radio" :name="'q' + q.id" value="true" v-model="answers[q.id]"> <span>{{ t('pack.true') }}</span></label>
            <label class="opt pick"><input type="radio" :name="'q' + q.id" value="false" v-model="answers[q.id]"> <span>{{ t('pack.false') }}</span></label>
          </div>

          <textarea v-if="q.type === 'essay'" v-model="answers[q.id]" class="field essay" rows="4" :placeholder="t('exam.essayPh')"></textarea>
        </div>
        <button class="btn" :disabled="submitting" @click="submitExam">{{ submitting ? t('exam.grading') : t('exam.submit') }}</button>
      </div>

      <div v-if="result" class="pack">
        <div class="score">{{ t('exam.score') }} {{ result.score }}%</div>
        <div v-for="(item, i) in result.items" :key="item.id" class="qbox" :class="item.is_correct ? 'good' : 'bad'">
          <div class="qtype">{{ item.is_correct ? t('exam.correct') : t('exam.wrong') }}</div>
          <p class="txt"><b>{{ i + 1 }}. {{ item.question }}</b></p>
          <p class="txt">{{ t('exam.yourAnswer') }} {{ item.user_answer || t('exam.noAnswer') }}</p>
          <p v-if="item.type !== 'true_false' || !item.is_correct" class="txt">{{ t('exam.rightAnswer') }} {{ item.correct_answer }}</p>
          <p v-if="item.feedback" class="txt sub">{{ item.feedback }}</p>
        </div>
        <p v-if="generated" class="ok">{{ generated }}</p>
        <div class="row">
          <button class="btn" @click="startExam">{{ t('exam.again') }}</button>
          <button class="btn gold" :disabled="generating" @click="newBank">{{ generating ? t('exam.generating') : t('exam.newBank') }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

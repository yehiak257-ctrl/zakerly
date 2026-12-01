<script setup>
import { ref, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import ExamRunner from '../components/ExamRunner.vue'
import { state, loadSubjects, loadDocuments } from '../store'
import { t } from '../i18n'

const route = useRoute()
const subjectId = ref(null)
const readyFiles = ref([])
const chosenFile = ref(null)

async function loadFiles(id) {
  chosenFile.value = null
  readyFiles.value = []
  if (!id) return
  await loadDocuments(id)
  readyFiles.value = state.files.filter(f => f.status === 'ready')
}

watch(subjectId, loadFiles)

onMounted(async () => {
  if (!state.subjects.length) await loadSubjects()
  const fromSubject = Number(route.query.subject)
  if (fromSubject) {
    subjectId.value = fromSubject
    await loadFiles(fromSubject)
    const fromFile = Number(route.query.file)
    for (const file of readyFiles.value) {
      if (file.id === fromFile) chosenFile.value = file
    }
  } else if (state.subjects.length) {
    subjectId.value = state.subjects[0].id
  }
})
</script>

<template>
  <div>
    <h2>{{ t('nav.exam') }}</h2>
    <ExamRunner v-if="chosenFile" :key="chosenFile.id" :file="chosenFile" @close="chosenFile = null" />
    <div v-else class="card">
      <select class="sel" v-model="subjectId">
        <option v-for="s in state.subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
      </select>
      <p v-if="!readyFiles.length" class="sub">{{ t('pack.noFiles') }}</p>
      <button v-for="f in readyFiles" :key="f.id" class="btn ghost block filebtn" @click="chosenFile = f">{{ f.name }}</button>
    </div>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import { sendRequest } from './api'
import { wait } from './config'
import { labels } from './labels'
import AdminPage from './components/AdminPage.vue'
import ChatPage from './components/ChatPage.vue'
import FindingsPage from './components/FindingsPage.vue'
import LoginPage from './components/LoginPage.vue'
import SourceView from './components/SourceView.vue'

const state = ref(null)
const error = ref('')
const page = ref('chat')
/** What the source area shows: { citation }, { evidence } or { document } with a number. */
const source = ref(null)
let timer

async function load() {
  clearTimeout(timer)
  try {
    const result = await sendRequest('state')
    Object.assign(labels, result.labels)
    state.value = result
    error.value = ''
  } catch (e) {
    error.value = e.message
  }
  const documents = state.value?.documents
  // While documents are still being imported, or the server is starting, look again soon.
  if (error.value || (documents && documents.ready < documents.total) || documents?.total === 0)
    timer = setTimeout(load, wait.import)
}

function show(name) {
  page.value = name
  source.value = null
}

async function logout() {
  await sendRequest('logout', 'POST').catch(() => {})
  source.value = null
  page.value = 'chat'
  load()
}

const clearUser = () => (state.value = { user: null })
onMounted(() => {
  load()
  window.addEventListener('logged-out', clearUser)
})
onUnmounted(() => window.removeEventListener('logged-out', clearUser))
</script>

<template>
  <header class="top">
    <strong class="brand">Audit assistant</strong>
    <span
      class="synthetic"
      title="The company, the people and all documents are invented. Any similarity is accidental."
    >
      Synthetic data
    </span>
    <template v-if="state?.user">
      <nav>
        <button type="button" :class="{ active: page === 'chat' }" @click="show('chat')">Chat</button>
        <button type="button" :class="{ active: page === 'findings' }" @click="show('findings')">Findings</button>
        <button v-if="state.user.is_admin" type="button" :class="{ active: page === 'admin' }" @click="show('admin')">
          Admin
        </button>
      </nav>
      <span class="user">
        {{ state.user.name }}
        <button type="button" class="plain" @click="logout">Log out</button>
      </span>
    </template>
  </header>
  <p v-if="error" class="notice bad" role="alert">{{ error }}</p>
  <template v-if="state?.user">
    <p v-if="state.documents.ready < state.documents.total || !state.documents.total" class="notice">
      Documents are being imported: {{ state.documents.ready }} of {{ state.documents.total || '…' }} are ready. Answers
      can be incomplete until then.
    </p>
    <main :class="{ 'with-source': source }">
      <!-- Kept alive, so that a running answer is not lost when another page is opened. -->
      <KeepAlive>
        <ChatPage v-if="page === 'chat'" :state="state" :source="source" @open="source = $event" @changed="load" />
        <FindingsPage v-else-if="page === 'findings'" key="findings" @open="source = $event" />
        <AdminPage v-else key="admin" />
      </KeepAlive>
      <SourceView v-if="source" :source="source" @close="source = null" />
    </main>
  </template>
  <LoginPage v-else-if="state" @done="load" />
</template>

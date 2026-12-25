<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { api, ask } from '../api'
import { AnswerStatus, MessageRole, StepState, StreamEvent } from '../enums'
import { labels, languageList } from '../labels'
import ChatMessage from './ChatMessage.vue'
import FilterPanel from './FilterPanel.vue'

const props = defineProps({ state: Object, source: Object })
const emit = defineEmits(['open', 'changed'])

const conversations = ref([])
const current = ref(null)
const messages = ref([])
const question = ref('')
const filters = ref({})
const running = ref(null)
const error = ref(null)
const list = ref(null)
const side = ref(false)
let cancel

const limit = computed(() => props.state.ai.question_chars)
const tooLong = computed(() => [...question.value].length > limit.value)

const loadList = async () => (conversations.value = await api('conversations').catch(() => conversations.value))
onMounted(loadList)

async function scroll() {
  await nextTick()
  list.value?.scrollTo({ top: list.value.scrollHeight, behavior: 'smooth' })
}

async function open(id) {
  if (running.value) return
  error.value = null
  side.value = false
  try {
    const conversation = await api(`conversations/${id}`)
    current.value = id
    messages.value = conversation.messages
    emit('open', null)
    await nextTick()
    list.value?.scrollTo({ top: 0 })
  } catch (e) {
    error.value = e
  }
}

function start() {
  if (running.value) return
  current.value = null
  messages.value = []
  error.value = null
  side.value = false
  emit('open', null)
}

async function remove(id) {
  if (!confirm('Delete this conversation? Findings proposed in it are kept.')) return
  await api(`conversations/${id}`, 'DELETE').catch((e) => (error.value = e))
  if (current.value === id) start()
  loadList()
}

async function send(text = question.value) {
  text = text.trim()
  if (!text || running.value || [...text].length > limit.value) return
  error.value = null
  running.value = reactive({ role: MessageRole.Assistant, content: '', steps: [], citations: [], status: AnswerStatus.Running })
  messages.value.push({ role: MessageRole.User, content: text })
  scroll()
  cancel = new AbortController()
  let finished = false
  try {
    await ask({ question: text, conversation_id: current.value, filters: filters.value }, (event, data) => {
      const answer = running.value
      if (event === StreamEvent.Start) {
        current.value = data.conversation_id
        answer.lang = data.lang
        question.value = ''
      } else if (event === StreamEvent.Step) {
        const last = answer.steps.at(-1)
        if (last?.state === StepState.Running) answer.steps[answer.steps.length - 1] = data
        else answer.steps.push(data)
      } else if (event === StreamEvent.Text) {
        answer.content += data.text
      } else if (event === StreamEvent.Done) {
        messages.value.push(data.message)
        finished = true
      }
      scroll()
    }, cancel.signal)
    if (!finished) error.value = new Error('The connection was interrupted. Open the conversation again to see whether the answer was stored.')
  } catch (e) {
    if (e.name === 'AbortError') error.value = new Error('You cancelled the question. An AI call that was already running can still cost money.')
    else {
      // A question that was not accepted stays in the input field.
      if (e.code) messages.value.pop()
      error.value = e
    }
  }
  running.value = null
  loadList()
  emit('changed')
}

async function saved(position) {
  try {
    const { conversation_id: id } = await api(`saved/${position}`, 'POST')
    await loadList()
    await open(id)
  } catch (e) {
    error.value = e
  }
}
</script>

<template>
  <div class="chat-page">
    <aside :class="{ shown: side }">
      <button type="button" class="primary" :disabled="!!running" @click="start">New question</button>
      <FilterPanel v-model="filters" @open="emit('open', $event)" />
      <section>
        <h2>Conversations</h2>
        <p v-if="!conversations.length" class="soft">None yet.</p>
        <ul class="conversations">
          <li v-for="c in conversations" :key="c.id" :class="{ active: c.id === current }">
            <button type="button" class="plain" dir="auto" :disabled="!!running" @click="open(c.id)">{{ c.title }}</button>
            <button type="button" class="plain delete" title="Delete" aria-label="Delete conversation" :disabled="!!running" @click="remove(c.id)">×</button>
          </li>
        </ul>
      </section>
    </aside>

    <section class="chat">
      <button type="button" class="menu" @click="side = !side">{{ side ? 'Close' : 'Filters and conversations' }}</button>
      <div ref="list" class="messages" aria-live="polite">
        <div v-if="!messages.length" class="welcome">
          <h1>What do you want to know?</h1>
          <p>
            You review {{ labels.company }}, an invented construction and property company, after a change of ownership. Ask in {{ languageList() }}.
            Answers name their sources. The assistant reports possible violations; it does not decide who is guilty.
          </p>
          <p v-if="state.ai.problem" class="notice">
            {{ state.ai.problem }} You can still read the saved answers to the example questions.
          </p>
          <ul class="examples">
            <li v-for="e in state.examples" :key="e.position">
              <button type="button" class="card" :lang="e.lang" :dir="labels.directions[e.lang]" @click="state.ai.problem ? saved(e.position) : (question = e.question)">{{ e.question }}</button>
              <button type="button" class="plain" @click="saved(e.position)">Saved answer · {{ labels.languages[e.lang] }}</button>
            </li>
          </ul>
        </div>
        <ChatMessage v-for="(m, i) in messages" :key="m.id ?? `new-${i}`" :message="m" :source="source" @open="emit('open', $event)" />
        <ChatMessage v-if="running" :message="running" />
        <p v-if="error" class="notice bad" role="alert">{{ error.message }}<template v-if="[AnswerStatus.Off, AnswerStatus.Budget].includes(error.status)"> The example questions have saved answers: choose “New question”.</template></p>
      </div>
      <form class="ask" @submit.prevent="send()">
        <textarea v-model="question" dir="auto" rows="2" placeholder="Ask about the documents and records" aria-label="Question" :disabled="!!running" @keydown.enter.exact.prevent="!$event.isComposing && send()" />
        <button v-if="running" type="button" @click="cancel.abort()">Stop</button>
        <button v-else type="submit" class="primary" :disabled="!question.trim() || tooLong || !!state.ai.problem">Ask</button>
        <small :class="{ bad: tooLong }">
          {{ state.ai.problem ? state.ai.problem : `${[...question].length} of ${limit} characters` }}
          <template v-if="state.ai.simulated && !state.ai.problem"> · Simulated answers: fixed rules, no AI model</template>
          <template v-else-if="state.ai.local"> · The AI model runs locally and can take several minutes</template>
          <template v-else-if="!state.ai.problem"> · Questions and passages of documents are sent to an outside AI system, which may keep them for a time</template>
        </small>
      </form>
    </section>
  </div>
</template>

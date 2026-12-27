<script setup>
import { computed, nextTick, onMounted, ref, useTemplateRef } from 'vue'
import { useConversation } from '../composables/useConversation'
import { AnswerStatus } from '../enums'
import { labels, getLanguageList } from '../labels'
import ChatMessage from './ChatMessage.vue'
import FilterPanel from './FilterPanel.vue'

const props = defineProps({
  state: { type: Object, required: true },
  source: { type: Object, default: null },
})
const emit = defineEmits(['open', 'changed'])

const filters = ref({})
const isSideOpen = ref(false)
const list = useTemplateRef('list')

const chat = useConversation({
  async onOpen() {
    isSideOpen.value = false
    emit('open', null)
    await nextTick()
    list.value?.scrollTo({ top: 0 })
  },
  async onText() {
    await nextTick()
    list.value?.scrollTo({ top: list.value.scrollHeight, behavior: 'smooth' })
  },
  onDone: () => emit('changed'),
})
const { conversations, current, messages, question, running, error, loadList, open, openSaved, start, stop } = chat
onMounted(loadList)

const limit = computed(() => props.state.ai.question_chars)
const isTooLong = computed(() => [...question.value].length > limit.value)

function send() {
  const text = question.value.trim()
  if (text && !running.value && !isTooLong.value) chat.send(text, filters.value)
}

/** Only the last answer can be recorded, once, and only with verified sources. */
const isRecordable = (message, index) =>
  index === messages.value.length - 1 &&
  !running.value &&
  !props.state.ai.problem &&
  labels.answers[message.status]?.can_be_recorded &&
  message.citations?.length > 0 &&
  !message.findings?.length

function remove(id) {
  if (confirm('Delete this conversation? Findings proposed in it are kept.')) chat.remove(id)
}

function choose(example) {
  if (props.state.ai.problem) openSaved(example.position)
  else question.value = example.question
}
</script>

<template>
  <div class="chat-page">
    <aside :class="{ shown: isSideOpen }">
      <button type="button" class="primary" :disabled="!!running" @click="start">New question</button>
      <FilterPanel v-model="filters" @open="emit('open', $event)" />
      <section>
        <h2>Conversations</h2>
        <p v-if="!conversations.length" class="soft">None yet.</p>
        <ul class="conversations">
          <li v-for="c in conversations" :key="c.id" :class="{ active: c.id === current }">
            <button type="button" class="plain" dir="auto" :disabled="!!running" @click="open(c.id)">
              {{ c.title }}
            </button>
            <button
              type="button"
              class="plain delete"
              title="Delete"
              aria-label="Delete conversation"
              :disabled="!!running"
              @click="remove(c.id)"
            >
              ×
            </button>
          </li>
        </ul>
      </section>
    </aside>

    <section class="chat">
      <button type="button" class="menu" @click="isSideOpen = !isSideOpen">
        {{ isSideOpen ? 'Close' : 'Filters and conversations' }}
      </button>
      <div ref="list" class="messages" aria-live="polite">
        <div v-if="!messages.length" class="welcome">
          <h1>What do you want to know?</h1>
          <p>
            You review {{ labels.company }}, an invented construction and property company, after a change of ownership.
            Ask in {{ getLanguageList() }}. Answers name their sources. The agent reports possible violations; it does
            not decide who is guilty.
          </p>
          <p v-if="state.ai.problem" class="notice">
            {{ state.ai.problem }} You can still read the saved answers to the example questions.
          </p>
          <ul class="examples">
            <li v-for="e in state.examples" :key="e.position">
              <button type="button" class="card" :lang="e.lang" :dir="labels.directions[e.lang]" @click="choose(e)">
                {{ e.question }}
              </button>
              <button type="button" class="plain" @click="openSaved(e.position)">
                Saved answer · {{ labels.languages[e.lang] }}
              </button>
            </li>
          </ul>
        </div>
        <ChatMessage
          v-for="(m, i) in messages"
          :key="m.id ?? `new-${i}`"
          :message="m"
          :source="source"
          :can-record="isRecordable(m, i)"
          @open="emit('open', $event)"
          @record="chat.send(null, filters)"
        />
        <ChatMessage v-if="running" :message="running" />
        <p v-if="error" class="notice bad" role="alert">
          {{ error.message }}
          <template v-if="[AnswerStatus.Off, AnswerStatus.Budget].includes(error.status)">
            The example questions have saved answers: choose “New question”.
          </template>
        </p>
      </div>
      <form class="ask" @submit.prevent="send()">
        <textarea
          v-model="question"
          dir="auto"
          rows="2"
          placeholder="Ask about the documents and records"
          aria-label="Question"
          :disabled="!!running"
          @keydown.enter.exact.prevent="!$event.isComposing && send()"
        />
        <button v-if="running" type="button" @click="stop">Stop</button>
        <button v-else type="submit" class="primary" :disabled="!question.trim() || isTooLong || !!state.ai.problem">
          Ask
        </button>
        <small :class="{ bad: isTooLong }">
          {{ state.ai.problem ? state.ai.problem : `${[...question].length} of ${limit} characters` }}
          <template v-if="state.ai.is_simulated && !state.ai.problem">
            · Simulated answers: fixed rules, no AI model
          </template>
          <template v-else-if="state.ai.is_local">· The AI model runs locally and can take several minutes</template>
          <template v-else-if="!state.ai.problem">
            · Questions and passages of documents are sent to an outside AI system, which may keep them for a time
          </template>
        </small>
      </form>
    </section>
  </div>
</template>

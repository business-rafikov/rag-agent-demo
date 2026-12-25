<script setup>
import { computed } from 'vue'
import { direction, render, TOOLS } from '../text'

const props = defineProps({ message: Object, source: Object })
const emit = defineEmits(['open'])

const html = computed(() => render(props.message.content))
const dir = computed(() => (props.message.lang ? direction(props.message.lang) : 'auto'))

const NOTES = {
  incomplete: 'This answer is incomplete.',
  unverified: 'No source of this answer could be verified. Do not rely on it.',
  saved: 'Saved answer, prepared during development. No AI system was used now.',
  budget: 'No AI call was made.', off: 'No AI call was made.',
}
const TITLES = { failed: 'No answer', budget: 'No answer', off: 'No answer', incomplete: 'Incomplete' }

function click(event) {
  const number = Number(event.target.closest?.('.cite')?.dataset.number)
  const citation = number && props.message.citations.find((c) => c.number === number)
  if (citation) emit('open', { citation: citation.id })
}

const detail = (step) => {
  const { query, sql, expression, title, ...rest } = step.input ?? {}
  const more = Object.entries(rest).filter(([k]) => ['types', 'date_from', 'date_to', 'valid_on', 'language'].includes(k)).map(([k, v]) => `${k.replace('_', ' ')}: ${v}`)
  return [query ?? sql ?? expression ?? title, ...more].filter(Boolean).join(' · ')
}
</script>

<template>
  <article v-if="message.role === 'user'" class="message user" dir="auto" :lang="message.lang">{{ message.content }}</article>
  <article v-else class="message">
    <details v-if="message.steps?.length || message.status === 'running'" class="steps" :open="message.status === 'running'">
      <summary>{{ message.status === 'running' ? 'Working' : `${message.steps.length} ${message.steps.length === 1 ? 'step' : 'steps'}` }}<span v-if="message.status === 'running'" class="dots" /></summary>
      <ol>
        <li v-for="(s, i) in message.steps" :key="i" :class="s.state">
          <strong>{{ TOOLS[s.tool] ?? s.tool }}</strong>
          <span class="soft">{{ s.state === 'running' ? '…' : s.summary }}</span>
          <code v-if="detail(s)" dir="auto">{{ detail(s) }}</code>
          <span v-if="s.documents?.length" class="files">
            <button v-for="d in s.documents" :key="d.id" type="button" class="plain" @click="emit('open', { document: d.id })">{{ d.path }}</button>
          </span>
        </li>
        <li v-if="message.status === 'running' && message.steps.at(-1)?.state !== 'running'" class="running"><span class="soft">Waiting for the AI system…</span></li>
      </ol>
    </details>

    <p v-if="message.simulated" class="tag">Simulated answer, not from an AI model</p>
    <p v-if="NOTES[message.status]" class="tag" :class="{ warn: message.status !== 'saved' }">{{ NOTES[message.status] }}</p>
    <h3 v-if="TITLES[message.status] && !message.citations?.length">{{ TITLES[message.status] }}</h3>
    <!-- eslint-disable-next-line vue/no-v-html : made by render(), which does not let HTML through -->
    <div class="answer" :dir="dir" :lang="message.lang" @click="click" v-html="html" />

    <section v-if="message.citations?.length" class="sources">
      <h3>Sources</h3>
      <ol>
        <li v-for="c in message.citations" :key="c.number" :class="{ active: source?.citation === c.id }">
          <button type="button" class="plain" @click="emit('open', { citation: c.id })">
            <span class="number">{{ c.number }}</span> {{ c.path ?? `Record ${c.record_table} ${c.record_id}` }}
          </button>
          <blockquote v-if="c.quote" dir="auto">{{ c.quote }}</blockquote>
          <p v-if="c.translation" class="translation" :dir="dir" :lang="message.lang">{{ c.translation }}</p>
        </li>
      </ol>
      <p v-if="message.rejected" class="soft">{{ message.rejected }} further source{{ message.rejected > 1 ? 's' : '' }} could not be verified and {{ message.rejected > 1 ? 'were' : 'was' }} removed.</p>
    </section>
    <p v-if="message.findings?.length" class="notice">
      Proposed for the findings list: {{ message.findings.map((f) => f.title).join('; ') }}. Approve or reject it on the page “Findings”.
    </p>
    <p v-if="message.milliseconds" class="soft small">{{ (message.milliseconds / 1000).toFixed(1) }} s · ${{ message.cost.toFixed(4) }}</p>
  </article>
</template>

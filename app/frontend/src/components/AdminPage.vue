<script setup>
import { onActivated, ref, watch } from 'vue'
import { sendRequest } from '../api'
import { labels } from '../labels'
import { formatTime } from '../text'

const overview = ref(null)
const list = ref(null)
const page = ref(1)
const run = ref(null)
const error = ref('')

async function load() {
  try {
    const [newOverview, newList] = await Promise.all([
      sendRequest('admin/overview'),
      sendRequest(`admin/runs?page=${page.value}`),
    ])
    overview.value = newOverview
    list.value = newList
    error.value = ''
  } catch (e) {
    error.value = e.message
  }
}
onActivated(load)
watch(page, load)

async function toggle(id) {
  const isOpen = run.value?.run.id === id
  run.value = null
  if (isOpen) return
  try {
    run.value = await sendRequest(`admin/runs/${id}`)
  } catch (e) {
    error.value = e.message
  }
}

const formatUsd = (v) => `$${Number(v).toFixed(4)}`
</script>

<template>
  <section class="page-body">
    <div class="bar">
      <h1>Admin</h1>
      <button type="button" @click="load">Refresh</button>
    </div>
    <p v-if="error" class="notice bad" role="alert">{{ error }}</p>
    <div v-if="overview" class="tiles">
      <div class="card">
        <h2>AI system</h2>
        <p>
          {{ overview.provider }}
          <br />
          {{ overview.model }}
        </p>
        <p :class="overview.problem ? 'bad' : 'soft'">
          {{ overview.problem ?? (overview.is_free ? 'Ready, no cost' : 'Ready') }}
        </p>
      </div>
      <div
        v-for="(label, key) in { day: 'Spent today (UTC)', month: 'Spent this month (UTC)' }"
        :key="key"
        class="card"
      >
        <h2>{{ label }}</h2>
        <p>{{ formatUsd(overview.budget[key].spent) }} of {{ formatUsd(overview.budget[key].limit) }}</p>
        <meter :max="overview.budget[key].limit || 1" :value="overview.budget[key].spent" />
      </div>
      <div class="card">
        <h2>Documents</h2>
        <p>{{ overview.documents.ready ?? 0 }} ready, {{ overview.documents.failed ?? 0 }} failed</p>
        <p v-for="d in overview.failed_documents" :key="d.path" class="bad small">{{ d.path }}: {{ d.error }}</p>
      </div>
    </div>
    <p class="soft small">
      Limits and the off switch are set in the file .env, not here. Amounts reserved for running calls count as spent.
    </p>

    <h2>Questions to the agent</h2>
    <div v-if="list" class="table">
      <table>
        <thead>
          <tr>
            <th>Time</th>
            <th>User</th>
            <th>Question</th>
            <th>Model</th>
            <th>Result</th>
            <th>Tokens in / out</th>
            <th>Cost</th>
            <th>Seconds</th>
          </tr>
        </thead>
        <tbody>
          <template v-for="r in list.runs" :key="r.id">
            <tr>
              <td>{{ formatTime(r.created_at) }}</td>
              <td>{{ r.user }}</td>
              <td>
                <button type="button" class="plain" dir="auto" @click="toggle(r.id)">
                  {{ r.question }}
                </button>
              </td>
              <td>{{ r.model }}</td>
              <td :title="r.error">
                {{ r.status }}
                <template v-if="r.citations_rejected">({{ r.citations_rejected }} sources removed)</template>
              </td>
              <td>{{ r.input_tokens }} / {{ r.output_tokens }}</td>
              <td>{{ formatUsd(r.cost) }}</td>
              <td>{{ (r.milliseconds / 1000).toFixed(1) }}</td>
            </tr>
            <tr v-if="run?.run.id === r.id" class="detail">
              <td colspan="8">
                <p v-if="run.run.error" class="bad">{{ run.run.error }}</p>
                <ol>
                  <li v-for="s in run.steps" :key="s.id">
                    <strong>{{ labels.steps[s.kind] ?? s.kind }}</strong>
                    {{ s.summary }}
                    <span class="soft">
                      {{ s.milliseconds }} ms
                      <template v-if="s.cost !== null">
                        · {{ s.input_tokens }} / {{ s.output_tokens }} tokens · {{ formatUsd(s.cost) }}
                      </template>
                    </span>
                    <span v-if="s.error" class="bad">{{ s.error }}</span>
                    <code v-if="s.input" dir="auto">{{ s.input }}</code>
                    <span v-if="s.documents.length" class="soft small">{{ s.documents.join(', ') }}</span>
                  </li>
                </ol>
                <pre v-if="run.answer" dir="auto">{{ run.answer }}</pre>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    <p v-if="list?.pages > 1" class="buttons">
      <button type="button" :disabled="page === 1" @click="page--">Newer</button>
      {{ page }} of {{ list.pages }}
      <button type="button" :disabled="page === list.pages" @click="page++">Older</button>
    </p>
  </section>
</template>

<script setup>
import { computed, onActivated, ref } from 'vue'
import { sendRequest } from '../api'
import { wait } from '../config'
import { ExportStatus, FindingStatus } from '../enums'
import { labels } from '../labels'
import { formatMoney, formatTime } from '../text'

const emit = defineEmits(['open'])
const findings = ref(null)
const shown = ref('all')
const error = ref('')
const exporting = ref('')

const visible = computed(() => (findings.value ?? []).filter((f) => shown.value === 'all' || f.status === shown.value))

async function load() {
  try {
    findings.value = await sendRequest('findings')
  } catch (e) {
    error.value = e.message
  }
}
onActivated(load)

async function save(finding, change) {
  error.value = ''
  try {
    await sendRequest(`findings/${finding.id}`, 'PATCH', change)
    Object.assign(finding, change)
  } catch (e) {
    error.value = e.message
  }
}

async function exportAll() {
  error.value = ''
  exporting.value = 'Preparing the file…'
  try {
    const { id } = await sendRequest('exports', 'POST')
    for (let i = 0; i < wait.exportLooks; i++) {
      const { status } = await sendRequest(`exports/${id}`)
      if (status === ExportStatus.Ready) {
        exporting.value = ''
        location.href = `/api/exports/${id}/file`
        return
      }
      if (status === ExportStatus.Failed) break
      await new Promise((done) => setTimeout(done, wait.export))
    }
    error.value = 'The Excel file could not be created.'
  } catch (e) {
    error.value = e.message
  }
  exporting.value = ''
}
</script>

<template>
  <section class="page-body">
    <div class="bar">
      <h1>Findings</h1>
      <select v-model="shown" aria-label="Show">
        <option value="all">All</option>
        <option v-for="(label, s) in labels.finding_statuses" :key="s" :value="s">{{ label }}</option>
      </select>
      <button type="button" :disabled="!findings?.length || !!exporting" @click="exportAll">
        {{ exporting || 'Export to Excel' }}
      </button>
    </div>
    <p v-if="error" class="notice bad" role="alert">{{ error }}</p>
    <p v-if="findings && !findings.length" class="soft">
      No findings yet. Ask the assistant in the chat to record one, for example: “Record this as a finding.”
    </p>
    <article v-for="f in visible" :key="f.id" class="card finding">
      <header>
        <span class="tag warn">Possible violation</span>
        <span class="tag" :class="f.status">{{ labels.finding_statuses[f.status] }}</span>
        <span class="soft small">{{ formatTime(f.created_at) }}</span>
      </header>
      <h2 dir="auto">{{ f.title }}</h2>
      <p dir="auto">{{ f.explanation }}</p>
      <p v-if="f.law || f.amount" class="soft">
        {{ f.law }}
        <template v-if="f.law && f.amount">·</template>
        <template v-if="f.amount">{{ formatMoney(f.amount) }} {{ labels.currency }}</template>
      </p>
      <ul class="evidence">
        <li v-for="e in f.evidence" :key="e.id">
          <button type="button" class="plain" @click="emit('open', { evidence: e.id })">
            {{ e.path ?? `Record ${e.record_table} ${e.record_id}` }}
          </button>
          <blockquote v-if="e.quote" dir="auto">{{ e.quote }}</blockquote>
        </li>
      </ul>
      <label>
        Comment
        <textarea
          :value="f.comment"
          rows="2"
          dir="auto"
          :maxlength="labels.comment_chars"
          @change="save(f, { comment: $event.target.value })"
        />
      </label>
      <div class="buttons">
        <button
          type="button"
          class="primary"
          :disabled="f.status === FindingStatus.Approved"
          @click="save(f, { status: FindingStatus.Approved })"
        >
          Approve
        </button>
        <button
          type="button"
          :disabled="f.status === FindingStatus.Rejected"
          @click="save(f, { status: FindingStatus.Rejected })"
        >
          Reject
        </button>
        <button
          v-if="f.status !== FindingStatus.Proposed"
          type="button"
          class="plain"
          @click="save(f, { status: FindingStatus.Proposed })"
        >
          Undo decision
        </button>
      </div>
    </article>
  </section>
</template>

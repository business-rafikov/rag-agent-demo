<script setup>
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue'
import { sendRequest } from '../api'
import { labels } from '../labels'
import PdfView from './PdfView.vue'

const props = defineProps({ source: { type: Object, required: true } })
const emit = defineEmits(['close'])
const data = ref(null)
const error = ref('')
const body = useTemplateRef('body')

watch(
  () => props.source,
  async (source) => {
    const [kind, id] = Object.entries(source)[0]
    error.value = ''
    try {
      const result = await sendRequest(
        `${{ citation: 'citations', evidence: 'evidence', document: 'documents' }[kind]}/${id}`,
      )
      if (props.source !== source) return
      data.value = result
      await nextTick()
      body.value?.querySelector('mark')?.scrollIntoView({ block: 'center' })
    } catch (e) {
      data.value = null
      error.value = e.message
    }
  },
  { immediate: true },
)

const document = computed(() => data.value?.document)
const highlight = computed(() => data.value?.highlight)

/** The text of a page in three parts: before, inside and after the quote. Positions count whole characters, as in the backend. */
function getParts(page) {
  const h = highlight.value
  if (!h || h.page !== page.number) return [page.text, '', '']
  const letters = [...page.text]
  return [
    letters.slice(0, h.start).join(''),
    letters.slice(h.start, h.start + h.length).join(''),
    letters.slice(h.start + h.length).join(''),
  ]
}
</script>

<template>
  <section class="source" aria-label="Source">
    <header>
      <div>
        <h2 v-if="document">{{ document.path }}</h2>
        <h2 v-else-if="data?.record">Record {{ data.record.table }} {{ data.record.id }}</h2>
        <p v-if="document" class="soft small">
          {{ labels.document_types[document.type] }}
          <template v-if="document.doc_date">· {{ document.doc_date }}</template>
          <template v-if="document.valid_from">
            · valid from {{ document.valid_from }}
            <template v-if="document.valid_to">to {{ document.valid_to }}</template>
          </template>
          <template v-if="document.version">· version {{ document.version }}</template>
          <template v-if="document.languages">
            ·
            {{
              document.languages
                .split(',')
                .map((l) => labels.languages[l])
                .join(', ')
            }}
          </template>
          <strong v-if="document.is_draft">· Draft, not signed</strong>
        </p>
      </div>
      <a v-if="document" :href="`/api/documents/${document.id}/file`" target="_blank" rel="noopener">Original file</a>
      <button type="button" aria-label="Close source" @click="emit('close')">×</button>
    </header>
    <p v-if="error" class="notice bad" role="alert">{{ error }}</p>
    <p v-if="document?.ocr_confidence" class="notice">
      This is a scan. Its text was recognised automatically with {{ document.ocr_confidence }}% confidence and can
      contain mistakes.
    </p>
    <p v-if="data?.text_for_ai" class="notice bad">
      Warning: this document contains text addressed to AI systems. The assistant is told not to follow it, but check
      answers that use this document with care.
      <q dir="auto">{{ data.text_for_ai }}</q>
    </p>
    <p v-if="document && 'highlight' in data && !highlight" class="notice">
      The passage could not be marked, because the document has changed since the answer.
    </p>

    <PdfView
      v-if="document?.format === 'pdf'"
      :key="document.id"
      :document="document.id"
      :pages="data.pages"
      :highlight="highlight"
    />
    <div v-else-if="document" ref="body" class="paper">
      <p class="soft small">Text of the file. Open the original file to see its layout.</p>
      <pre
        v-for="page in data.pages"
        :key="page.number"
        dir="auto"
      ><template v-for="(part, i) in getParts(page)" :key="i"><mark v-if="i === 1 && part">{{ part }}</mark><template v-else>{{ part }}</template></template></pre>
    </div>
    <dl v-else-if="data?.record" class="record">
      <template v-for="(value, key) in data.record.values" :key="key">
        <dt>{{ key }}</dt>
        <dd dir="auto">{{ value ?? '–' }}</dd>
      </template>
    </dl>
  </section>
</template>

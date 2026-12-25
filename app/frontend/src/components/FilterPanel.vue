<script setup>
import { onMounted, ref, watch } from 'vue'
import { api } from '../api'
import { wait } from '../config'
import { labels } from '../labels'

const emit = defineEmits(['open'])
/** Filters for the search. The backend applies them to every search of the agent. */
const filters = defineModel({ type: Object, required: true })
const options = ref({ suppliers: [], properties: [] })
const empty = () => ({ types: [], date_from: '', date_to: '', language: '', supplier_id: '', property_id: '' })
const values = ref(empty())
const name = ref('')
const found = ref(null)

const active = () =>
  Object.fromEntries(Object.entries(values.value).filter(([, v]) => (Array.isArray(v) ? v.length : v !== '')))

let timer
function look() {
  clearTimeout(timer)
  timer = setTimeout(async () => {
    const query = new URLSearchParams()
    for (const [key, value] of Object.entries({ ...active(), ...(name.value && { name: name.value }) })) {
      for (const v of [value].flat()) query.append(Array.isArray(value) ? `${key}[]` : key, v)
    }
    found.value = await api(`documents?${query}`).catch(() => null)
  }, wait.typing)
}

watch(
  values,
  () => {
    filters.value = active()
    look()
  },
  { deep: true },
)
watch(name, look)
onMounted(async () => {
  look()
  options.value = await api('options').catch(() => options.value)
})

function reset() {
  values.value = empty()
}
</script>

<template>
  <section>
    <h2>
      Search only in
      <button v-if="Object.keys(active()).length" type="button" class="plain" @click="reset">Reset</button>
    </h2>
    <div class="types">
      <label v-for="(label, type) in labels.document_types" :key="type">
        <input v-model="values.types" type="checkbox" :value="type" />
        {{ label }}
      </label>
    </div>
    <div class="fields">
      <label>
        From
        <input v-model="values.date_from" type="date" />
      </label>
      <label>
        To
        <input v-model="values.date_to" type="date" />
      </label>
      <label>
        Language
        <select v-model="values.language">
          <option value="">All</option>
          <option v-for="(label, code) in labels.languages" :key="code" :value="code">{{ label }}</option>
        </select>
      </label>
      <label>
        Property
        <select v-model="values.property_id">
          <option value="">All</option>
          <option v-for="p in options.properties" :key="p.id" :value="p.id">{{ p.name }}</option>
        </select>
      </label>
      <label class="wide">
        Supplier
        <select v-model="values.supplier_id">
          <option value="">All</option>
          <option v-for="s in options.suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
      </label>
    </div>
    <p v-if="Object.keys(active()).length" class="soft small">
      The filters apply to documents. Questions to the database are not limited by them.
    </p>
    <details class="browse">
      <summary>{{ found ? `${found.total} documents` : 'Documents' }}</summary>
      <input v-model="name" type="search" placeholder="File name or number" aria-label="File name or number" />
      <ul v-if="found">
        <li v-for="d in found.documents" :key="d.id">
          <button type="button" class="plain" @click="emit('open', { document: d.id })">{{ d.path }}</button>
        </li>
      </ul>
      <p v-if="found && found.pages > 1" class="soft small">The first {{ found.documents.length }} are shown.</p>
    </details>
  </section>
</template>

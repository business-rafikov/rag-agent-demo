import { reactive } from 'vue'

/** Names of languages, document types, statuses and so on. The backend sends them with the first request, so there is only one list. */
export const labels = reactive({
  company: '',
  currency: '',
  comment_chars: null,
  languages: {},
  directions: {},
  document_types: {},
  steps: {},
  finding_statuses: {},
  answers: {},
})

/** "English, French or Arabic" */
export const getLanguageList = () =>
  new Intl.ListFormat('en-GB', { type: 'disjunction' }).format(Object.values(labels.languages))

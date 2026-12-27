import { reactive, ref } from 'vue'
import { sendRequest, ask } from '../api'
import { AnswerStatus, MessageRole, StepState, StreamEvent } from '../enums'

/**
 * The conversations of the user, the open one, and the answer that is being written.
 * onOpen: another conversation is shown. onText: the open one has grown. onDone: an answer has ended.
 */
export function useConversation({ onOpen, onText, onDone }) {
  const conversations = ref([])
  const current = ref(null)
  const messages = ref([])
  const question = ref('')
  const running = ref(null)
  const error = ref(null)
  let cancel

  async function loadList() {
    conversations.value = await sendRequest('conversations').catch(() => conversations.value)
  }

  function show(id, list) {
    error.value = null
    current.value = id
    messages.value = list
    onOpen()
  }

  async function open(id) {
    if (running.value) return
    try {
      const conversation = await sendRequest(`conversations/${id}`)
      show(id, conversation.messages)
    } catch (e) {
      error.value = e
    }
  }

  function start() {
    if (!running.value) show(null, [])
  }

  async function openSaved(position) {
    try {
      const { conversation_id: id } = await sendRequest(`saved/${position}`, 'POST')
      await loadList()
      await open(id)
    } catch (e) {
      error.value = e
    }
  }

  async function remove(id) {
    try {
      await sendRequest(`conversations/${id}`, 'DELETE')
      if (current.value === id) start()
    } catch (e) {
      error.value = e
    }
    loadList()
  }

  function addStep(step) {
    const { steps } = running.value
    if (steps.at(-1)?.state === StepState.Running) steps.pop()
    steps.push(step)
  }

  const handlers = {
    [StreamEvent.Start](data) {
      current.value = data.conversation_id
      running.value.lang = data.lang
      messages.value.at(-1).content = data.question
      if (!running.value.isRecording) question.value = ''
    },
    [StreamEvent.Step]: addStep,
    [StreamEvent.Text](data) {
      running.value.content += data.text
    },
    [StreamEvent.Done](data) {
      messages.value.push(data.message)
      running.value.isFinished = true
    },
  }

  function explain(e) {
    if (e.name === 'AbortError') {
      return new Error('You cancelled the question. An AI call that was already running can still cost money.')
    }
    // A question that was not accepted stays in the input field.
    if (e.code) messages.value.pop()
    return e
  }

  /** Asks a question, or presses the button "Record as finding" for the last answer if there is no text. */
  async function send(text, filters) {
    error.value = null
    running.value = reactive({
      role: MessageRole.Agent,
      content: '',
      steps: [],
      citations: [],
      status: AnswerStatus.Running,
      isFinished: false,
      isRecording: !text,
    })
    messages.value.push({ role: MessageRole.User, content: text ?? '…' })
    onText()
    cancel = new AbortController()
    try {
      await ask(
        { ...(text ? { question: text } : { is_recording: true }), conversation_id: current.value, filters },
        (event, data) => {
          handlers[event]?.(data)
          onText()
        },
        cancel.signal,
      )
      if (!running.value.isFinished) {
        throw new Error(
          'The connection was interrupted. Open the conversation again to see whether the answer was stored.',
        )
      }
    } catch (e) {
      error.value = explain(e)
    }
    running.value = null
    loadList()
    onDone()
  }

  return {
    conversations,
    current,
    messages,
    question,
    running,
    error,
    loadList,
    open,
    openSaved,
    remove,
    send,
    start,
    stop: () => cancel?.abort(),
  }
}

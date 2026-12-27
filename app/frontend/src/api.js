/** Requests to the backend. The browser never talks to an AI system or knows its key. */

function getHeaders() {
  const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1]
  return {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...(token && { 'X-XSRF-TOKEN': decodeURIComponent(token) }),
  }
}

async function createError(response) {
  const body = await response.json().catch(() => ({}))
  const text = {
    401: 'Please log in again.',
    419: 'The page is too old. Please load it again.',
    429: 'Too many requests. Please wait a minute.',
  }[response.status]
  const error = new Error(
    (body.status && body.message) || text || body.message || 'The server is not available. Please try again later.',
  )
  error.code = response.status
  error.status = body.status
  if (response.status === 401) window.dispatchEvent(new Event('logged-out'))
  return error
}

export async function sendRequest(path, method = 'GET', body) {
  const response = await fetch(`/api/${path}`, {
    method,
    headers: getHeaders(),
    body: body && JSON.stringify(body),
  }).catch(() => {
    throw new Error('The server cannot be reached.')
  })
  if (!response.ok) throw await createError(response)
  return response.json()
}

/** Sends a question and calls onEvent(name, data) for every event of the answer. */
export async function ask(body, onEvent, signal) {
  const response = await fetch('/api/ask', {
    method: 'POST',
    headers: getHeaders(),
    body: JSON.stringify(body),
    signal,
  })
  if (!response.ok) throw await createError(response)
  const reader = response.body.pipeThrough(new TextDecoderStream()).getReader()
  let buffer = ''
  for (;;) {
    const { done, value } = await reader.read()
    if (done) return
    buffer += value
    const events = buffer.split('\n\n')
    buffer = events.pop()
    for (const event of events) {
      const [name, data] = event.split('\n')
      onEvent(name.slice(7), JSON.parse(data.slice(6)))
    }
  }
}

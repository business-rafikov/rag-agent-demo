/** Fixed values used by the backend. They must be the same as in app/Enums, which a test checks. Their labels come from the backend, see labels.js. */
export const AnswerStatus = Object.freeze({ Running: 'running', Off: 'off', Budget: 'budget', Saved: 'saved' })
export const MessageRole = Object.freeze({ User: 'user', Assistant: 'assistant' })
export const StepState = Object.freeze({ Running: 'running', Done: 'done', Error: 'error' })
export const FindingStatus = Object.freeze({ Proposed: 'proposed', Approved: 'approved', Rejected: 'rejected' })
export const StreamEvent = Object.freeze({ Start: 'start', Step: 'step', Text: 'text', Done: 'done' })
export const ExportStatus = Object.freeze({ Ready: 'ready', Failed: 'failed' })

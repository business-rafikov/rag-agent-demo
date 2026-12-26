# User interface

Requirements are in CLAUDE.md. Built in stage 6 in `app/frontend/`:

- Three areas: conversations and filters, chat with agent steps, document view with the highlighted passage. On narrow screens the document opens over the chat.
- Interface language: English. Questions and answers in any dataset language; text direction is set per message and per quote.
- A permanent "synthetic data" label, and a "possible violation" label on every finding.
- Separate pages: findings, admin (agent runs, cost, budget).
- Labels on answers: simulated, saved, incomplete, or "no source could be verified". Removed sources are counted under the answer.
- A warning in the document view and on the answer if a document contains text addressed to AI systems: [security.md](security.md#hostile-input).
- PDF files are shown as they are, with the passage marked on the page. Word, Excel, e-mail and XML files are shown as text; the original can be downloaded.
- The filters apply to searches in documents, not to questions to the database.
- Answers are written to the screen after their sources are checked; until then the steps are shown live.
- Fonts for all scripts except Chinese are included. Chinese uses the font of the computer, because a complete Chinese font is very large.

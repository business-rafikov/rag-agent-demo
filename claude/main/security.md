# Security and spending limits

Status: specification, not built.

## Limits

`.env` sets the values, backend code enforces them. If a financial value is missing or invalid, the app makes no paid AI calls.

| `.env` | Default | Meaning |
|---|---|---|
| `AI_ENABLED` | true | Off switch for all AI calls |
| `AI_MAX_COST_PER_QUESTION_USD` | 0.50 | Financial limit |
| `AI_DAILY_BUDGET_USD` | 2 | Financial limit, whole system |
| `AI_MONTHLY_BUDGET_USD` | 30 | Financial limit, whole system |
| `AI_MAX_QUESTION_CHARS` | 1000 | |
| `AI_MAX_OUTPUT_TOKENS` | 8000 | Per AI call, thinking included |
| `AI_MAX_STEPS` | 8 | AI calls per question |
| `AI_MAX_TOOL_RESULT_CHARS` | 12000 | |
| `AI_MAX_CONVERSATION_QUESTIONS` | 10 | |
| `AI_MAX_REQUESTS_PER_USER_DAY` | 10 | |
| `AI_MAX_REQUESTS_PER_IP_DAY` | 20 | |
| `AI_MAX_RETRIES` | 1 | A repeated identical tool call stops the run |

A local model costs $0, so the financial limits never trigger; the other limits still apply.

- Before each call, the maximum cost is reserved in one locked database transaction: input bound by byte count at the cache-write price, plus full output. The real cost replaces it afterwards. A reservation whose call result is unknown stays charged.
- `AI_ENABLED=false` stops all agent and embedding calls. Saved answers to the 10 example questions still work.
- Import, embedding and tests are command-line only, with no web route.

## Limits to set in the providers' consoles

Needed only when a paid provider is used, whichever it is:

- a separate project or workspace and key for this app
- a monthly spend limit: $30 for a public demo, $150 during development
- prepaid credit, automatic top-up off

The default model (Claude Opus 5.6) requires that the provider keeps data for 30 days. The documents are synthetic, but users' questions are included, so the UI says so.

## Access

- `query_database` is the agent's tool for questions about records, such as "Which cash payments have no matching ledger record?". The AI model writes an SQL query, the backend checks and runs it, and the model gets the rows back. It uses its own MariaDB account: SELECT on listed views only, one parsed SELECT per call, row limit, statement time limit. It cannot read `app`.
- `evaluation/` and `generator/` are excluded by `.dockerignore` and never mounted. A test checks that neither exists in the containers.
- API keys exist only in the backend environment. No key is committed.
- Users are created by a command; there is no registration.

## Hostile documents

- Document text goes to the model only as tool results, marked as untrusted data. No tool can change records, send anything or fetch a URL.
- Files are parsed only in the worker container, with size, page and time limits. HTML and Markdown are sanitised before display.
- Five planted documents with hidden instructions are part of the tests.

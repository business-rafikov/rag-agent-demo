# Security and spending limits

Status: stage 1 proposal, waiting for approval.

## Spending limits (enforced in backend code, set in .env)

| Limit | Proposed value |
|---|---|
| Question length | 1,000 characters |
| Output per AI call | 8,000 tokens, thinking included |
| Agent steps per question | 8 |
| Cost per question | $0.50 |
| Tool result size | 12,000 characters |
| Conversation length | 10 questions |
| Requests per user / per IP address | 10 / 20 per day |
| Whole system | $2 per day, $30 per month |
| Retries | 1; a repeated identical tool call stops the run |

- Before each call, the maximum cost is reserved in one locked database transaction: input bound by byte count at the cache-write price, plus full output. The real cost replaces it afterwards. A reservation whose call result is unknown stays charged.
- `AI_ENABLED=false` stops all Claude and embedding calls. Saved answers to the 10 example questions still work.
- Import, embedding and tests are command-line only, with no web route.

## Limits to set in the providers' consoles

- **Anthropic:** a separate workspace and key for this project with a monthly spend limit of $30 for the public demo ($150 during development), prepaid credits, auto-reload off.
- **Voyage:** a separate key, the lowest available usage limit, and an alert if offered.

## Access

- `query_database` uses its own MariaDB account: SELECT on listed views only, one parsed SELECT per call, row limit, statement time limit. It cannot read `app`.
- `evaluation/` and `generator/` are excluded by `.dockerignore` and never mounted. A test checks that neither exists in the containers.
- API keys exist only in the backend environment. No key is committed.
- Users are created by a command; there is no registration.

## Hostile documents

- Document text goes to the model only as tool results, marked as untrusted data. No tool can change records, send anything or fetch a URL.
- Files are parsed only in the worker container, with size, page and time limits. HTML and Markdown are sanitised before display.
- Five planted documents with hidden instructions are part of the tests.

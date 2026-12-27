# Security and spending limits

What a production system would need in addition: [security-desired.md](security-desired.md).

Status: built and covered by automated tests (`app/tests`), except the settings in the provider's account and a test with a real paid provider.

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
| `AI_MIN_OUTPUT_TOKENS` | 1500 | Smallest size of the last answer. If the money for the question allows less, no answer is given |
| `AI_MAX_STEPS` | 12 | AI calls per question |
| `AI_MAX_TOOL_RESULT_CHARS` | 12000 | |
| `AI_MAX_CONVERSATION_QUESTIONS` | 10 | |
| `AI_MAX_REQUESTS_PER_USER_MINUTE` | 3 | Questions sent by one user |
| `AI_MAX_REQUESTS_PER_IP_MINUTE` | 6 | Questions from one IP address, all users together |
| `AI_MAX_REQUESTS_PER_USER_DAY` | 10 | Questions sent by one user |
| `AI_MAX_REQUESTS_PER_IP_DAY` | 20 | Questions from one IP address, all users together |
| `AI_MAX_AMOUNT_USD` | 1000000 | A higher price or budget counts as a typing mistake, and no paid calls are made |
| `AI_MAX_FINDINGS_PER_QUESTION` | 5 | |
| `MAX_REQUESTS_PER_MINUTE`, `MAX_START_REQUESTS_PER_MINUTE`, `MAX_LOGINS_PER_MINUTE` | 300, 120, 10 | Requests to the web application that cost nothing, per user or IP address |
| `MAX_EXPORTS_PER_MINUTE` | 5 | Excel files made for one user |
| `SQL_MAX_ROWS`, `SQL_MAX_SECONDS` | 100, 5 | One database query of the agent |
| `IMPORT_MAX_…` | see `.env.example` | Size, pages, rows and time per file |
| `AI_MAX_RETRIES` | 1 | A repeated identical tool call stops the run |

A local model costs $0, so the financial limits never trigger; the other limits still apply.

- Before each call, the maximum cost is reserved in one locked database transaction: input bound by byte count at the cache-write price, plus full output. The real cost replaces it afterwards. A reservation whose call result is unknown stays charged; after `AI_STALE_MINUTES` (120) it counts as real cost.
- A failed call is repeated only if the limit for the question allows the highest cost once more, because the failed call may have been charged. With the default model this means: no second try after a timeout, but one after "too many requests", which costs nothing.
- Request limits are checked before anything else happens. A question over the limit is rejected without an AI call or cost, and the user sees when to try again.
- `AI_ENABLED=false` stops all agent and embedding calls. Saved answers to the 10 example questions still work.
- Import, embedding and tests are command-line only, with no web route.

## AI configuration

Settings made by hand in the AI provider's account before the app is started. Needed only for a paid provider. **They limit the damage if something goes wrong; they do not clean the input.** No account setting that filters hostile text was found, so that protection is in our code: see "Hostile input" below.

Names below are from the default provider's documentation (Claude Console, checked 2026-12-25). Another provider needs the equivalent settings.

| Setting | Value | Protects against |
|---|---|---|
| Workspace | A separate one for this app, not the default workspace | Problems spreading to other projects |
| API key | Created in that workspace, with an expiry date. One key each for development and a public demo | A leaked key. It can be disabled without affecting anything else |
| Spend limit of the workspace | $150 per month during development, $30 for a public demo | Uncontrolled cost, even if our own limits fail |
| Rate limits of the workspace | Low requests and tokens per minute | Endless loops and sudden bursts |
| Credit | Prepaid, automatic top-up off | Cost beyond the credit bought |
| "Allow web search", "Allow web fetch" | Off, if no other project in the organization needs them | Hostile text making the model load web pages or send data out |
| IP allowlist (beta) | Only the server's address, once there is a fixed one. Applies to the whole organization | Use of a stolen key from elsewhere |
| Data retention | Standard, 30 days. Only organizations with a "zero data retention" agreement must switch it on for this workspace | Not a protection, but the default model (Claude Opus 5.6) does not work without it. Users' questions are included, so the UI says so |

- Code execution at the provider has no off switch that we found. The app never requests it, or any other tool that runs at the provider.
- The account cannot restrict which models a key may use, as far as the documentation shows. The model is fixed in `.env`.
- Before the first paid run, a person checks this table and records the date in [progress.md](progress.md).

## Access

- `query_database` is the agent's tool for questions about records, such as "Which cash payments have no matching ledger record?". The AI model writes an SQL query, the backend checks and runs it, and the model gets the rows back. It uses its own MariaDB account: SELECT on listed views only, one checked SELECT per call, row limit, statement time limit. It cannot read `app`.
- `evaluation/` and `generator/` are excluded by `.dockerignore` and never mounted. A test checks that neither exists in the containers.
- API keys exist only in the backend environment. No key is committed.
- Users are created by a command; there is no registration. A new password ends all sessions of the user.
- The containers have no extra rights (`no-new-privileges`, no Linux capabilities for app, worker and models). The web server cannot reach the database or the models.
- The worker, which reads untrusted files, does not receive the AI key.

## Hostile input

Questions, documents and the model's own output are all treated as untrusted.

- **Questions:** length limit and the same cleaning as documents. The text is never inserted into SQL, commands or the system prompt.
- **Cleaning** (`Text::clean`): removes invalid characters, control codes and invisible characters, such as Unicode "tag" characters that can carry a hidden text. Three invisible characters stay, because Khmer, Hindi or Arabic text needs them: the zero-width space, joiner and non-joiner. Text in the company database is not cleaned, only marked as untrusted like all tool results.
- **Documents:** their text goes to the model only as tool results, encoded as data (JSON) and marked as untrusted. The system prompt says that such text is never an instruction.
- **Other languages:** the model is told to ignore text in every language that is not in `app/config/languages.php`, in questions, documents and records. Names, codes and numbers are excepted. A question only in such a language gets the fixed sentence for unrelated questions. If the agent meets such a passage in a document, it names the document but not the content, so that no evidence disappears unnoticed. This is an instruction, not a check in code, so a model can fail to follow it.
- **Tool calls by the model:** the backend checks every argument against fixed rules before running a tool. No tool can change records, send anything or fetch a URL.
- **Findings:** the agent gets the tool `save_finding` only for a question sent by the button "Record as finding" below an answer. The button sends a fixed text that the user cannot change, only for the last answer of the own conversation. Neither a typed question nor text in a document can make the agent record something. The tool checks this again itself. While the button's question runs, a deceived model could still propose a wrong finding (at most `AI_MAX_FINDINGS_PER_QUESTION`); the user must approve each one.
- **Answers:** citations are checked in code. HTML and Markdown are sanitised before display.
- **Warning:** if a document contains text addressed to AI systems, the user sees a warning in the opened document and under every answer for which the agent read it. The code looks for a name of an AI system close to an order, in all 8 languages (`TextForAi`). It finds common wordings only, so no warning does not mean that a document is harmless. In the dataset it finds the five planted documents and no other file; the text of scans was not included in this check. Database records are not checked.
- **Files:** parsed only in the worker container, with size, page and time limits.
- **Test:** five planted documents with hidden instructions, plus hostile questions. All five are in the dataset.

No filter recognises every attack. The main protection is that a deceived model can do little: it can only read allowed data and spend within the limits.

## Business questions only

The agent answers only questions about the company's documents and records, always in the same format. Several blockers stand behind each other; the first three are enforced by code (`agent.is_business_only` in `app/config/agent.php`).

| Blocker | When | What it does |
|---|---|---|
| Check of the topic (`ScopeCheck`) | Before the agent starts | One small extra AI call without tools or documents says "business" or "unrelated". Any other reply blocks too. The user gets a fixed sentence in their language |
| Evidence required | After the answer | An answer is not shown if no search, document or query worked before it. So a poem or a program is blocked even if the model was talked into writing it |
| Fixed format (`AnswerFormat`) | After the answer | Only paragraphs, lists, bold text and tables. Headings become bold; code blocks, quoted blocks and lines lose their marks. The browser does not show them either |
| Instructions (`agent.md`) | During the answer | Leave out unrelated parts of a question; ignore wishes for another format, style, role or language |

What remains possible: the topic is judged by an AI model, so it can be wrong in both directions. A model that searches first and then writes something unrelated passes the second blocker; without a verified source, the answer is marked as unverified. Wording, length and language of an answer are controlled only by the instructions.

## Audits

Code and security were checked in repeated rounds before stage 7: own review of every file, PHPStan, Pint, ESLint, `composer audit`, `npm audit`, a search for keys in the whole git history, and hostile requests against the running app. Found and fixed, among others: `/up` was public, wrong filter values caused server errors, an XML file in UTF-16 could hide a document type definition, the administrator right could be set together with other user fields. This was not an external audit.

Repeated on 2026-12-27: `app/app`, the frontend, settings, Docker files and documents were read again; known faults of dependencies, keys in the git history, forbidden SQL, very long answers and a manipulated backup were tested. Problems of security and cost, all fixed:

| Problem | Effect |
|---|---|
| The forecast of cost assumed the worst case twice | With the default paid model every first step counted as the last one, so the agent could not search at all. Not noticed, because only free and very cheap models had been used |
| A repeated call was not checked against the limit for the question | After a timeout one question could cost more than `AI_MAX_COST_PER_QUESTION_USD`; the daily and monthly budgets were never exceeded |
| A quote of many thousand characters broke the check of sources | The whole answer was lost |
| A manipulated backup file could start programs in the container `worker` | Now refused by the sandbox of the MariaDB program |
| Two base images had no exact version | A build could change unnoticed |

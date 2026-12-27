# AI: connector, agent and models

Status: built. Tested with `simulated` and with a free model through `ollama`; since 2026-12-26 also with Claude Haiku 5.5. Costs: [costs.md](costs.md). Limits: [security.md](security.md). Tests and reasons: [../decisions/007-agent-model.md](../decisions/007-agent-model.md).

## Generic connector

The agent talks to one connector in the backend and does not know which AI system answers. Changing the system means changing `.env`, not code.

| `.env` | Default | Meaning |
|---|---|---|
| `AI_PROVIDER` | `anthropic` | Which AI system is used, see below |
| `AI_MODEL` | `claude-opus-5-6` | Model name at that provider |
| `AI_API_KEY` | empty | Key; not needed for local models |
| `AI_BASE_URL` | empty | Address, only for local or compatible servers |
| `AI_PRICE_INPUT` | 4.00 | $ per million tokens |
| `AI_PRICE_OUTPUT` | 20.00 | $ per million tokens |
| `AI_PRICE_CACHE_READ` | 0.20 | $ per million tokens |
| `AI_PRICE_CACHE_WRITE` | 5.00 | $ per million tokens |
| `AI_TIMEOUT_SECONDS` | 180 | Longest wait for one reply. Local models without a graphics card need more, for example 600 |
| `AI_CONTEXT_TOKENS` | 24576 | Only for `ollama`: how much text the model can read at once. More needs more memory |

**How the `AI_PRICE_*` values are used:** they are our own copy of the provider's price list and are never sent to the provider. A reply reports the tokens used, not the cost, so the backend calculates it:

- Before each call: the highest possible cost, checked against the financial limits in [security.md](security.md). If it could exceed one, the call is not made. Only the last answer may instead become shorter, but not below `AI_MIN_OUTPUT_TOKENS`.
- After each call: the real cost, tokens used × price ÷ 1,000,000 for each of the four kinds, added to the recorded spending.
- "Cache" is text the provider remembers from an earlier call. Writing it costs slightly more than normal input, reading it again much less. `AI_PRICE_INPUT` applies to new text that is not cached.
- If a value is lower than the real price, the limits stop too late. Update the values when the model or its prices change. The spend limit in the provider's console is the second protection.

| `AI_PROVIDER` | Connects to | Cost |
|---|---|---|
| `anthropic` (default) | Claude API | Paid |
| `ollama` | Free models on the own computer | $0 |
| `openai-compatible` | Any server or service with this common interface | Depends on the service |
| `simulated` | Scripted replies, no AI | $0 |

The list is in `app/config/providers.php`. **To add a provider,** add an entry there: its connection in the library laravel/ai, address, required settings, and whether it is free. No other code changes. A provider with an interface like OpenAI's needs no entry; use `openai-compatible` with `AI_BASE_URL`.

**Free models answer badly:** small ones are only useful to see how the app works. Results: [../decisions/007-agent-model.md](../decisions/007-agent-model.md).

**To use a free local model:** start the app, download a model that can use tools into the container `models`, set `AI_PROVIDER=ollama`, `AI_MODEL` and a longer `AI_TIMEOUT_SECONDS` in `.env`, then run `docker compose up -d` again. A 5 GB model needs about 8 GB of free memory. Model names are listed on ollama.com; check the licence of each model first.

```bash
docker compose exec models ollama pull MODEL_NAME
```

- Another system can be added as a new connector without touching the agent, tools or UI. The model must be able to use tools.
- **A key is missing:** the app starts normally, makes no AI calls and shows saved answers to the example questions.
- **A price is missing or invalid:** no calls to a paid provider. Prices must be changed together with the model.
- There is no automatic switch to another provider, so nothing unexpected can cost money.

## Agent loop

- Built on the Laravel AI SDK (`laravel/ai`, MIT), which already contains these connections.
- Our own step before every model call checks the off switch, budget and repeated tool calls. Confirmed with tests: no call can go around it.
- The system prompt names the answer language and requires opening the contract before judging a price or payment. Both clearly improved the results of free models.
- Handled outcomes: refusal (the topic is fraud, so false refusals are possible), output limit, invalid tool call, timeout, rate limit, provider down.
- Before the first step, one small extra call decides whether the question concerns the company: [security.md](security.md#business-questions-only). It counts towards the same limits. If it fails, the question is not answered.
- "Not found" is accepted only if at least one search or query worked. Otherwise the user is told that the search failed.
- `save_finding` is offered to the model only after the user presses "Record as finding": [security.md](security.md#hostile-input). It only creates a proposal. The record is saved when the user clicks approve; the model cannot do that.
- Prompts and tool descriptions are in `app/resources/prompts/`, because each model may need changes.
- The last permitted step, or the last one that the money allows, is announced to the model, and it cannot use tools in it. So a long search still ends with an answer. The forecast: this step costs about as much as the one before, and the next one can cost the most possible. With the default model and limit, 3 to 6 tool calls fit into one question if every result has the greatest size (calculated in `PaidStepsTest`, not measured with the real model).
- The model ends every answer with the mark "answered" or "not found". Why this is not JSON: [strange-solutions.md](strange-solutions.md#tags-in-the-text-instead-of-json). If the mark is missing, or an answer marked "not found" has sources, one small extra call decides. It counts towards the same limits, and the answer is kept if this call fails.
- Saved answers to the example questions are in `app/resources/data/examples.php`. They were written during development, not by an AI call in the app. A test checks every quote and record.

## Embeddings

- An embedding is a list of 1,024 numbers that describes the meaning of a text. Similar meanings give similar numbers, also across languages.
- Model: BGE-M3, local and free: [../decisions/006-embedding-models.md](../decisions/006-embedding-models.md). It is independent of the agent's model.
- Ollama is the program that runs BGE-M3, because PHP cannot run AI models itself. The same program can run a free agent model.
- The computed embeddings are saved in `embeddings/`, compressed and in parts under 50 MB, with the model name and a hash of each passage. A new installation loads them and computes only what is missing.
- Changing the embedding model needs the owner's approval, because everything must be recomputed.

## Tests without a paid API

- `simulated` understands one kind of question: an invoice against its contract, for example "Does invoice BA-2024-0273 charge more than the contract price?" Press "Record as finding" below the answer to try the findings page. Other questions show the best passages.
- Automated tests use `simulated`. Tools, search, database, citation checks, limits and cost accounting run for real.
- Real agent behaviour can be tried with a free local model through `ollama`.
- Simulated answers are labelled in the UI and never counted in test results. Results always name the model used.

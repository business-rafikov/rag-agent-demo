# AI: agent and models

Status: specification, not built. Costs: [costs.md](costs.md). Limits: [security.md](security.md).

## Models

- **Agent:** any model that can use tools. Provider, model and key are set in `.env`; the code does not know which one is used.
- **For testing: a free local model**, chosen in [../decisions/007-agent-model.md](../decisions/007-agent-model.md). A paid API such as Claude can replace it by changing `.env`.
- **Embeddings:** BGE-M3, 1024 dimensions, local: [../decisions/006-embedding-models.md](../decisions/006-embedding-models.md). A change needs the owner's approval, because all vectors must be recomputed.

| `.env` | Free local test | Claude later |
|---|---|---|
| `AI_PROVIDER` | `ollama` | `anthropic` |
| `AI_MODEL` | name of the local model | name of the Claude model |
| `AI_API_KEY` | empty | the key |
| `AI_PRICE_INPUT`, `AI_PRICE_OUTPUT`, `AI_PRICE_CACHE_READ`, `AI_PRICE_CACHE_WRITE` | 0 | prices in $ per million tokens |

If the provider is not local and a price is missing, the app refuses to make AI calls.

## Agent loop

- Built on the Laravel AI SDK (`laravel/ai`, MIT). It supports Ollama, Anthropic and other providers, and replaces a separate Anthropic SDK.
- Our own step in front of every model call checks the off switch, budget and repeated tool calls. The SDK's source has a hook for this; to be confirmed with a test when building.
- The SDK's automatic switch to another provider stays off, so no unexpected provider can cost money.
- Handled outcomes: refusal (the topic is fraud, so false refusals are possible), output limit, invalid tool call, timeout, rate limit, provider down.
- `save_finding` only creates a proposal. The record is saved when the user clicks approve; the model cannot do that.
- Prompts and tool descriptions are kept in separate files, because each model may need changes.

## Simulation mode

- `AI_PROVIDER=simulated` replays scripted replies for the example questions. Used by automated tests and on computers too small for a local model.
- Tools, search, database, citation checks, limits and cost accounting run for real.
- Simulated answers are labelled in the UI and never counted in test results.

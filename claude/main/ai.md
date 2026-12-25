# AI: agent and models

Status: stage 1 proposal, waiting for approval. Costs: [costs.md](costs.md).

## Models

- **Agent: Claude Opus 5.6** (`claude-opus-5-6`, set in .env), effort `medium`. In stage 5 it is compared with Sonnet 5.6 and Haiku 5.5 on development questions only.
- Opus 5.6 requires 30-day data retention at Anthropic. The data is synthetic, but visitors' questions are included, so the UI will say so.
- **Embeddings: BGE-M3** (1024 dimensions), run locally by Ollama: free, no key. Compared with five other open models in [../decisions/006-embedding-models.md](../decisions/006-embedding-models.md). `voyage-4-large` is not compared yet.

## Agent loop

- Own loop in Laravel, not a hosted agent: every call must pass our budget check, logging and citation check.
- History is append-only, with thinking blocks returned unchanged, as the API requires. The stable prefix (tools, system prompt) is cached.
- Handled outcomes: refusal (the topic is fraud, so false refusals are possible), output limit, schema failure, timeout, rate limit, provider down.
- `save_finding` only creates a proposal. The record is saved when the user clicks approve; the model cannot do that.

## Simulation mode (no API key yet)

- The Claude client sits behind one interface with two versions: real and simulated. `.env` selects one.
- The simulated version replays scripted model replies for the example questions. Tools, search, database, citation checks, limits and cost accounting run for real.
- Simulated answers are labelled as such in the UI and are never counted in test results.
- What stays unknown until real tests: answer quality, refusals, real cost and time per question.

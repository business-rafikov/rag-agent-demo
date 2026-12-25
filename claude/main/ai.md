# AI: agent and models

Status: stage 1 proposal, waiting for approval. Costs: [costs.md](costs.md).

## Models

- **Agent: Claude Opus 5.6** (`claude-opus-5-6`, set in .env), effort `medium`. In stage 5 it is compared with Sonnet 5.6 and Haiku 5.5 on development questions only.
- Opus 5.6 requires 30-day data retention at Anthropic. The data is synthetic, but visitors' questions are included, so the UI will say so.
- **Embeddings:** compare BGE-M3 (local, 1024 dimensions) with `voyage-4-large` in stage 4. Stage 3 uses `voyage-4-large` provisionally, because it needs no model server.

## Agent loop

- Own loop in Laravel, not a hosted agent: every call must pass our budget check, logging and citation check.
- History is append-only, with thinking blocks returned unchanged, as the API requires. The stable prefix (tools, system prompt) is cached.
- Handled outcomes: refusal (the topic is fraud, so false refusals are possible), output limit, schema failure, timeout, rate limit, provider down.
- `save_finding` only creates a proposal. The record is saved when the user clicks approve; the model cannot do that.

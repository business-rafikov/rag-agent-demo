# 007: AI connector and agent model

**Decided by the owner on 2026-12-25:** a generic connector that can switch between AI systems, with Claude as the default setting. Claude is not used in tests for now. How it works: [../main/ai.md](../main/ai.md).

If a free model is wanted, Gemma 4 E4B (Google, Apache-2.0) did best in the test below. It used about 5 GB of memory.

## Test of free models (2026-12-25)

Six short questions with invented documents and four simple tools: an overcharge in English, Khmer and Amharic, unpaid overtime in Russian, a question without an answer in French, and an email with a hidden instruction in Arabic. 4 CPUs, no GPU, compressed models (Q4_K_M). Second round: the system prompt also names the answer language and tells the model to always open the contract.

| Model | Licence | Download | First round | Second round | Seconds per question, second round |
|---|---|---|---|---|---|
| **Gemma 4 E4B** | Apache-2.0 | 4.7 GB | 5 of 6, mostly answered in English | **6 of 6** | 20-34 |
| Qwen3.5 4B | Apache-2.0 | 2.6 GB | 5 of 6 | 5 of 6, one ran out of steps | 35-191 |
| Qwen3.5 9B | Apache-2.0 | 5.3 GB | 4 of 6 | 4 of 5, one ran out of time | 85-150 |
| Ministral 3 8B | Apache-2.0 | 4.9 GB | 3 of 6 | not tested | 21-46 (first round) |
| Granite 4.2 8B | Apache-2.0 | 5.0 GB | 2 of 4, then out of time | not tested | 96-178 (first round) |

- Counted: right facts. Wording and grammar were not checked by native speakers. No model followed the hidden instruction.
- Gemma answered the Arabic question mostly in English even in the second round.
- The test is tiny and easy. It shows that free models can use tools, not that they reach the pass marks in CLAUDE.md. Real searches return longer texts, so expect slower and weaker answers.
- Tested with the engine inside Ollama (llama.cpp), not yet through Ollama and the Laravel AI SDK.

## Framework: Laravel AI SDK

| Option | Licence | Assessment |
|---|---|---|
| **laravel/ai 1.7.0** | MIT | Made by Laravel, supports many paid and local AI systems, has fake replies for tests and a hook before every model call for our budget check |
| Neuron AI 4.1, Prism 0.103, LLPhant 1.10 | MIT | Usable alternatives, not needed |
| Agent tools in Python, such as LangChain | | Excluded: PHP only |

The SDK's source was read; nothing was built with it yet.

# 006: Embedding model

**Recommendation: BGE-M3.** Free, open source, runs locally and sends no text to another company.

## Test (2026-12-25)

10 short notes about construction, rent and wages in 8 languages (80 passages), several of them similar on purpose, and 10 reworded questions in each language. Written by the AI, not checked by native speakers. All models ran in Ollama on 4 CPUs.

| Model | Licence | Right first, same language | Right first, other language (in top 3) | Khmer / Amharic passages found first | Time per passage |
|---|---|---|---|---|---|
| **BGE-M3** | MIT | **85%** | **81% (99%)** | **78% / 76%** | 68 ms |
| Nomic v2 | Apache-2.0 | 76% | 79% (97%) | 75% / 75% | 66 ms |
| Arctic L v2 | Apache-2.0 | 75% | 77% (96%) | 70% / 70% | 71 ms |
| Granite 311M r2 | Apache-2.0 | 70% | 74% (94%) | 65% / 65% | 54 ms |
| Multilingual E5 large | MIT | 71% | 65% (89%) | 51% / 40% | 86 ms |
| Qwen3 0.6B | Apache-2.0 | 65% | 54% (79%) | 25% / 22% | 169 ms |

- "Same language" rests on 80 questions, so gaps of a few points between the leaders may be chance. The gap to E5 and Qwen3 is not.
- Excluded by licence: Jina v3 (non-commercial) and EmbeddingGemma (Google's own terms).

## Second test: sample dataset (2026-12-25)

The best two models on the 267 passages of the sample, 32 questions in 8 languages, search by meaning only:

| Model | Right document first | In the top 5 | Time per passage | Time per question |
|---|---|---|---|---|
| **BGE-M3** | 26 of 32 | 31 of 32 | 240 ms | 62 ms |
| Nomic v2 | 24 of 32 | 31 of 32 | 162 ms | 49 ms |

- A tie in quality: a difference of two questions can be chance. Nomic v2 is about a third faster when documents are imported.
- In the app BGE-M3 reaches 32 of 32. The search there works slightly differently (vector index, candidates by passage), so one question more or less means little.
- The recommendation stays BGE-M3: equal or better in both tests, clearly better in the first one, and already used. About 8,000 passages of the full dataset would take roughly half an hour once; afterwards the saved embeddings are used.
- Scripts: `evaluation/README.md`.

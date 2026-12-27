# Progress

**Current stage:** closed by the owner on 2026-12-26. All stages are built, and the full dataset (3,063 files) is in use. The final test reached 89 of 100 with Claude Haiku 5.5.

**Finished**
- Stage 1: plan and all decisions
- Stage 2: sample dataset, approved: [../data/dataset.md](../data/dataset.md)
- Stage 3: login, chat, invoice against contract, clickable citations, spending limits, off switch
- Stage 4: import, OCR and search, measured: [../features/language-search.md](../features/language-search.md), [../decisions/006-embedding-models.md](../decisions/006-embedding-models.md)
- Stage 5: agent with six tools and a check of every citation: [ai.md](ai.md)
- Stage 6: user interface: [ui.md](ui.md)
- Stage 7: 100 test questions and the scoring are ready; final result 89 of 100 with Claude Haiku 5.5: [README](../../README.md#level-of-correctness)
- Stage 8: full dataset, imported and measured, with the 100 questions; the separate run on the sample was left out
- Stage 9: README, `LICENSE` and updated documents
- After closing: Snowball for word endings, names by fixed rules, settings split by language, and new audits of security, quality and documents (2026-12-27)

**Values read during import, compared with the correct ones (3,063 files)**

| Files | Correct |
|---|---|
| Contracts, invoices (PDF), electronic invoices, delivery notes, price lists, rules, laws | all |
| E-mails | 2,097 of 2,100 |
| **Invoices as scans** | **2,046 of 2,288 (89%)** |

**Open problems**
- The result of 89 of 100 was measured before the blockers for unrelated questions, the instruction to ignore other languages and the list of forbidden formats were added. Whether they block real questions by mistake or change the answers was not measured, because that needs a paid model
- Only Claude Haiku 5.5 and a small free model were tried, not the default model: [../decisions/007-agent-model.md](../decisions/007-agent-model.md). Until 2026-12-27 a wrong forecast of cost would have stopped the default model from searching: [security.md](security.md#audits). Corrected and tested with imitated replies only
- **Two of five pass marks are missed** with Claude Haiku 5.5, counted by code: 12% false alarms (mark under 10%) and 19 of 20 "not found" (mark 20). Reasons and weak points: [haiku_final.md](../../evaluation/results/haiku_final.md)
- Scans: about one value in nine is wrong or missing, although only good, slightly tilted scans were tested (details: [dataset.md](../data/dataset.md)). The page is always shown next to the answer, so it can be checked
- No native speaker has checked any text, including the saved answers
- Tried on Linux only: here and on an empty computer of GitHub, including the download of the embedding model. Not tried on Windows or Mac
- Search finds a right document in the top 5 for 28 of 32 development questions: [../features/language-search.md](../features/language-search.md)
- `quality-test.yml` must not be started without a new decision of the owner: [qa.md](qa.md#quality-test)

**Left for the owner:** read about 10 answers. The keys were removed by the owner on 2026-12-26.

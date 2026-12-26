# Progress

**Current stage:** all stages are built, and the full dataset (3,063 files) is in use. The final test ran twice with Claude Haiku 5.5.

**Finished**
- Stage 1: plan and all decisions
- Stage 2: sample dataset, approved: [../data/dataset.md](../data/dataset.md)
- Stage 3: login, chat, invoice against contract, clickable citations, spending limits, off switch
- Stage 4: import, OCR and search, measured: [../features/language-search.md](../features/language-search.md), [../decisions/006-embedding-models.md](../decisions/006-embedding-models.md)
- Stage 5: agent with six tools and a check of every citation: [ai.md](ai.md)
- Stage 6: user interface: [ui.md](ui.md)
- Stage 7: 100 test questions and the scoring are ready; done twice with Claude Haiku 5.5
- Stage 8: full dataset, imported and measured, with the 100 questions; the separate run on the sample was left out
- Stage 9: README, `LICENSE` and updated documents

**Values read during import, compared with the correct ones (3,063 files)**

| Files | Correct |
|---|---|
| Contracts, invoices (PDF), electronic invoices, delivery notes, price lists, rules, laws | all |
| E-mails | 2,097 of 2,100 |
| **Invoices as scans** | **2,046 of 2,288 (89%)** |

**Open problems**
- Only Claude Haiku 5.5 and a small free model were tried, not the default model: [../decisions/007-agent-model.md](../decisions/007-agent-model.md)
- **Three of five pass marks are missed** with Claude Haiku 5.5, counted by code: 70 of 100 correct (mark 85), 16% false alarms (mark under 10%), 10 of 20 "not found" (mark 20). Read by hand the first two are about 86 and 7%: [haiku_second_run.md](../../evaluation/results/haiku_second_run.md)
- In both runs the agent did not know the tables for apartment sales, buildings, wages and safety training: a fault in the app cut the list of tables. Fixed, being measured again
- Scans: about one value in nine is wrong or missing, although only good, slightly tilted scans were tested (details: [dataset.md](../data/dataset.md)). The page is always shown next to the answer, so it can be checked
- No native speaker has checked any text, including the saved answers
- Tried on Linux only: here and on an empty computer of GitHub, including the download of the embedding model. Not tried on Windows or Mac
- Search finds a right document in the top 5 for 29 of 32 development questions: [../features/language-search.md](../features/language-search.md)

**Next step, if the owner wants it:** improve the agent with new development questions, then repeat the 100 questions. The mistakes in the final test are already known, so a later result is slightly too good, and the README must say so.

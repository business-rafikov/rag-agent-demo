# Progress

**Current stage:** all stages are built, and the full dataset (3,063 files) is in use. The final test ran once with Claude Haiku 5.5.

**Finished**
- Stage 1: plan and all decisions
- Stage 2: sample dataset, approved: [../data/dataset.md](../data/dataset.md)
- Stage 3: login, chat, invoice against contract, clickable citations, spending limits, off switch
- Stage 4: import, OCR and search, measured: [../features/language-search.md](../features/language-search.md), [../decisions/006-embedding-models.md](../decisions/006-embedding-models.md)
- Stage 5: agent with six tools and a check of every citation: [ai.md](ai.md)
- Stage 6: user interface: [ui.md](ui.md)
- Stage 7: 100 test questions and the scoring are ready; one full run is done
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
- **Three of five pass marks are missed** with Claude Haiku 5.5: 65 of 100 correct (mark 85), 20% false alarms (mark under 10%), 8 of 20 "not found" (mark 20). Reached: citations 99%, planted problems found 90%. Details: [README](../../README.md)
- The full texts of the answers were lost in the first run because of a mistake in the test script, now corrected. So nobody could check by hand whether the scoring was fair
- Scans: about one value in nine is wrong or missing, although only good, slightly tilted scans were tested (details: [dataset.md](../data/dataset.md)). The page is always shown next to the answer, so it can be checked
- No native speaker has checked any text, including the saved answers
- Tried on Linux only: here and on an empty computer of GitHub, including the download of the embedding model. Not tried on Windows or Mac
- Search finds a right document in the top 5 for 29 of 32 development questions: [../features/language-search.md](../features/language-search.md)

**Next step:** repeat the 100 questions to get the full answers and check the scoring by hand. Then improve the agent with separate development questions, not with the final ones.

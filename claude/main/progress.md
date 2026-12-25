# Progress

**Current stage:** 3-6 built. All review notes of the owner so far are done; the rules from them are in [coding.md](coding.md). Stage 7 (test questions and results) starts when the review is finished.

**Finished**
- Stage 1: plan and all decisions
- Stage 2: sample dataset, approved: [../data/dataset.md](../data/dataset.md)
- Stage 3: login, chat, invoice against contract, clickable citations, spending limits, off switch
- Stage 4: import, OCR and search, measured: [../features/language-search.md](../features/language-search.md), [../decisions/006-embedding-models.md](../decisions/006-embedding-models.md)
- Stage 5: agent with six tools and a check of every citation: [ai.md](ai.md)
- Stage 6: user interface: [ui.md](ui.md)

**Values read during import, compared with the correct ones (103 files)**

| Files | Correct |
|---|---|
| Invoices (PDF), electronic invoices, delivery notes, price lists, rules, laws | all |
| Contracts | 88 of 91 |
| E-mails | 59 of 60 |
| **Invoices as scans** | **71 of 84 (85%)** |

**Open problems**
- No paid AI model has been tried. The free model trial is in [../decisions/007-agent-model.md](../decisions/007-agent-model.md)
- The pass marks are not measured yet; this is stage 7
- Scans: about one value in seven is wrong or missing. The page is always shown next to the answer, so it can be checked
- No native speaker has checked any text, including the saved answers
- Not tried on a computer other than the development environment, and the download of the embedding model at the first start (1.2 GB) could not be tried there
- 100 files are an easy test for search

**Asked for by the owner, to do at the very end**
- `LICENSE` in the root: proprietary, all rights reserved, only for review (text given by the owner; adapted to this project)
- README sections "Project status" (may be incomplete; legal status not verified) and "Licence", which links to `LICENSE`

**Next step:** stage 7: 100 test questions and the results table. The full dataset (stage 8) needs a separate start.

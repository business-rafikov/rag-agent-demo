# Progress

**Current stage:** 7 and 8 in progress. The full dataset (3,063 files) is in the repository and its import is checked. Search embeddings are being computed; the 100 test questions have not been completed. README and `LICENSE` are drafted.

**Finished**
- Stage 1: plan and all decisions
- Stage 2: sample dataset, approved: [../data/dataset.md](../data/dataset.md)
- Stage 3: login, chat, invoice against contract, clickable citations, spending limits, off switch
- Stage 4: import, OCR and search, measured: [../features/language-search.md](../features/language-search.md), [../decisions/006-embedding-models.md](../decisions/006-embedding-models.md)
- Stage 5: agent with six tools and a check of every citation: [ai.md](ai.md)
- Stage 6: user interface: [ui.md](ui.md)

**Values read during import, compared with the correct ones (3,063 files)**

| Files | Correct |
|---|---|
| Contracts, invoices (PDF), electronic invoices, delivery notes, price lists, rules, laws | all |
| E-mails | 2,097 of 2,100 |
| **Invoices as scans** | **2,037 of 2,288 (89%)**; one of the 154 files failed, corrected in the code but not yet imported again |

**Open problems**
- No paid AI model has been tried. The free model trial is in [../decisions/007-agent-model.md](../decisions/007-agent-model.md)
- The pass marks are not measured yet; this is stage 7
- Scans: about one value in nine is wrong or missing. The page is always shown next to the answer, so it can be checked
- No native speaker has checked any text, including the saved answers
- Not tried on a computer other than the development environment, and the download of the embedding model at the first start (1.2 GB) could not be tried there
- Search is not yet measured with the full dataset

**Asked for by the owner, to do at the very end**
- `LICENSE` in the root: proprietary, all rights reserved, only for review (text given by the owner; adapted to this project)
- README sections "Project status" (may be incomplete; legal status not verified) and "Licence", which links to `LICENSE`

**Next step:** save the embeddings, measure search, run the 100 questions on the sample and on the full dataset, then add the results to the README.

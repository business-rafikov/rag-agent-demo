# 003: Decisions needed before any code

The owner allows code only after every point here is settled. Settled points are in [../main/approvals.md](../main/approvals.md).

## Still open

| # | Question | Recommendation |
|---|---|---|
| 1 | Free model for testing | Gemma 4 E4B: [007-agent-model.md](007-agent-model.md) |
| 2 | Mroonga (GPL) under the same exception as MariaDB | Yes: it is a plugin that runs only inside MariaDB |
| 3 | How to store the computed embeddings in the repository | Compressed and split into parts under 50 MB |
| 4 | Default values of the limits | As listed in [../main/security.md](../main/security.md) |
| 5 | CLAUDE.md contradicts later decisions: "stop after each stage", "deploy it online" in stage 3 | Change both to match the settled points below |

## Settled 2026-12-25

- Tests: "without RAG" is only a test comparison and stays. 40 list questions cover every planted problem; code checks numbers and citations, an AI model grades wording, the owner checks 10.
- The agent does not depend on one AI provider; Claude is optional.
- All financial limits are set in `.env`.
- The dataset generator is hidden from the app, because its code shows where the errors are planted.
- Embedding comparison: [006-embedding-models.md](006-embedding-models.md).
- Work order: stages 2-6 in one go, with one stop for the owner to check the 100-file sample before the full dataset.
- Login and limits are built now; the app runs locally.

## Dataset and story (accepted 2026-12-25)

| Point | Decision |
|---|---|
| Planted problems | About 120 in the full set, 25 in the sample, plus innocent look-alikes |
| Names | "Meridian Habitat Group", "Republic of Valdoria", "Valdorian crown (VCR)"; checked for real namesakes before use |
| Period | 24 months, 2024-2025; ownership change on 2026-01-15 |
| Language shares | English 25%, French 15%, Russian 13%, Arabic 12%, Chinese 11%, Hindi 9%, Khmer 8%, Amharic 7%; about 30% of documents mix 2-3 languages |
| Scans | 20% of invoices, with simulated rotation, noise and stamps |
| Amharic dates | Some documents show both calendars; the import stores the Gregorian date |

## Later, when there is an API budget

Account and key of a paid AI provider, development budget, server and domain, publishing the repository.

## Risks

| Risk | Response |
|---|---|
| Prompts tuned on the local model may not suit another model | Keep them in separate files; plan a correction round after a change |
| A small local model is slow and makes more mistakes, so the pass marks may be missed | Report real numbers per model; compare with a paid API later |
| OCR of Khmer, Amharic, Arabic and Hindi scans may be poor | Record confidence, mark fields uncertain, report results per language |
| Embedding model may be weaker on real documents than in the first check | Measured in stage 4; keyword search is the second route |
| Scripts may render wrongly in PDFs | Render with a browser engine and Noto fonts, check pages as images, extract the text back and compare |
| The model may refuse fraud questions | Count refusals separately, adjust the auditor framing on development questions |
| Pass marks may be missed, most likely in Khmer, Amharic and on scans | Report real numbers |
| With a paid API, the daily budget allows only about 12 questions to an expensive model | Saved example answers; cheaper model if quality is equal |
| Cloud session ends during a long import | Repeatable import, work committed in small steps |

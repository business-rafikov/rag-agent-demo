# 003: Decisions needed before any code

The owner allows code only after every point here is settled. Settled points are in [../main/approvals.md](../main/approvals.md).

## Still open

| # | Question | Recommendation |
|---|---|---|
| 3 | CLAUDE.md still asks for a comparison with Voyage | Remove that requirement, use BGE-M3 |
| 5a | First Claude model when real tests start | Opus 5.6, then compare with cheaper ones |
| 5b | Hide the dataset generator from the app | Yes: its code shows where the errors are planted |
| 5c | How to store the computed embeddings in the repository | Compressed and split into parts under 50 MB |
| 5d | Spending limits | $0.50 per question, $2 per day, $30 per month; all in [../main/security.md](../main/security.md) |

## Settled 2026-12-25

- Tests: "without RAG" is only a test comparison and stays. 40 list questions cover every planted problem; code checks numbers and citations, Claude grades wording, the owner checks 10.
- Embedding comparison is done now: [006-embedding-models.md](006-embedding-models.md).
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

Anthropic Console account and key, development budget, server and domain, publishing the repository.

## Risks

| Risk | Response |
|---|---|
| The agent is built without ever talking to the real model, so prompts and tool descriptions will need changes later | Keep them in separate files; plan a correction round when real tests start |
| OCR of Khmer, Amharic, Arabic and Hindi scans may be poor | Record confidence, mark fields uncertain, report results per language |
| Embedding model may be weaker on real documents than in the first check | Measured in stage 4; keyword search is the second route |
| Scripts may render wrongly in PDFs | Render with a browser engine and Noto fonts, check pages as images, extract the text back and compare |
| Claude may refuse fraud questions | Count refusals separately, adjust the auditor framing on development questions |
| Pass marks may be missed, most likely in Khmer, Amharic and on scans | Report real numbers |
| The daily budget allows only about 12 Opus questions | Saved example answers; cheaper model if stage 5 shows equal quality |
| Cloud session ends during a long import | Repeatable import, work committed in small steps |

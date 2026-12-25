# 003: Decisions needed before any code

The owner allows code only after every point here is settled. Settled points are in [../main/approvals.md](../main/approvals.md).

## Still open

| # | Question | Recommendation |
|---|---|---|
| 1 | Test "without RAG": keep it? It means asking the same questions to Claude without giving it any documents, to show what the search adds | Keep it. Costs about $3 when the real tests run |
| 2 | Other test rules: 40 list questions cover every planted problem; code checks numbers and citations, Claude grades wording, the owner checks 10 | Accept |
| 3 | Embedding model: use free BGE-M3 now, compare with Voyage later | Accept |
| 4 | Work order. CLAUDE.md asks for a stop after each stage | Build stages 2-6 in one go, with one stop: the owner checks the 100-file sample before the full dataset is generated |
| 5 | Remaining technical points: start with Opus 5.6 later; generator hidden from the app; embedding export compressed and split; limits as in [../main/security.md](../main/security.md) | Accept |
| 6 | Login and limits, although there is no public demo | Build them now, as CLAUDE.md asks; the app runs locally |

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

Anthropic Console account and key, Voyage key, development budget, server and domain, publishing the repository.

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

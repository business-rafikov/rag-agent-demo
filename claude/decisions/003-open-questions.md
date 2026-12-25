# 003: Risks and points to settle before building

## Points in the brief that need a decision

| # | Issue | Proposal |
|---|---|---|
| 1 | "80% of planted problems found" can't be measured if the 100 questions touch only some problems | Plant about 120 problems in the full set and 25 in the sample. About 40 of the 80 answerable questions ask for lists, together covering every planted problem |
| 2 | "Without RAG" is undefined | Same model, no tools and no documents |
| 3 | The generator reveals the answers as much as `evaluation/` does | Keep `generator/` out of all images too |
| 4 | Embedding export for the full set may exceed 50 MB per file | Store as 16-bit numbers, compressed and split into parts |
| 5 | Files produced by one generator are cleaner than real ones | Simulate scans (rotation, noise, stamps) and say so in the README |

## Risks

| Risk | Response |
|---|---|
| OCR of Khmer, Arabic and Hindi scans may be poor | Record confidence, mark fields uncertain, report results per language. Fewer scans in these languages is a fallback, only with approval |
| Khmer, Hindi and Arabic may render wrongly in PDFs | Render through a browser engine with Noto fonts, check pages as images, extract the text back and compare. No native-speaker check is available |
| Claude may refuse fraud questions | Count refusals separately, adjust the auditor framing on development questions |
| Pass marks may be missed, most likely in Khmer and on scans | Report real numbers |
| The $2 daily budget allows only about 12 Opus questions | Saved example answers; cheaper model if stage 5 shows equal quality |
| Long imports can be lost when the cloud session ends | Repeatable import, work committed in small steps |

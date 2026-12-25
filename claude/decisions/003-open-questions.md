# 003: Decisions needed before any code

The owner allows code only after every point here is settled. Each has a recommendation; "accept all" is a valid answer. Settled points move to [../main/approvals.md](../main/approvals.md).

## A. Dataset and story

| # | Question | Recommendation |
|---|---|---|
| A1 | How many planted problems? | About 120 in the full set, 25 in the sample, plus innocent look-alikes to test false alarms |
| A2 | Names and setting | Company "Meridian Habitat Group", country "Republic of Valdoria", currency "Valdorian crown (VCR)"; all invented, checked for real namesakes before use |
| A3 | Period covered | 24 months, 2024-2025; ownership change on 2026-01-15 |
| A4 | Language shares | English 25%, French 15%, Russian 13%, Arabic 12%, Chinese 11%, Hindi 9%, Khmer 8%, Amharic 7%, by main language. About 30% of all documents mix 2-3 languages |
| A5 | Share of scans among invoices | 20%, with simulated rotation, noise and stamps |
| A6 | Amharic dates | Some documents show Ethiopian and Gregorian dates; the import stores the Gregorian date |

## B. Tests

| # | Question | Recommendation |
|---|---|---|
| B1 | How to measure "80% of planted problems found" | About 40 of the 80 answerable questions ask for lists that together cover every planted problem |
| B2 | What is "without RAG"? | Same model, no tools and no documents |
| B3 | Who grades answers? | Code checks numbers, IDs and citations; Claude grades the wording; you spot-check 10 |
| B4 | Choice of embedding model | Highest top-5 rate wins. If the difference is under 3 points, Voyage, because it needs a smaller server. You approve the result in stage 4 |

## C. Technology

| # | Question | Recommendation |
|---|---|---|
| C1 | Agent model | Start with Opus 5.6; choose finally after the stage 5 comparison. It requires 30-day data retention at Anthropic |
| C2 | Extra Python service for reading files and OCR | Yes, used only during import |
| C3 | Keep the generator away from the app, like `evaluation/` | Yes, it reveals the answers |
| C4 | Embedding export above 50 MB | 16-bit numbers, compressed, split into parts |
| C5 | Spending limits | Values in [../main/security.md](../main/security.md) |

## D. Public demo

| # | Question | Recommendation |
|---|---|---|
| D1 | Server | Hetzner, see [002-hosting.md](002-hosting.md). You order it and own the account |
| D2 | Domain | A subdomain of a domain you own |
| D3 | Who can log in? | One admin account for you and separate accounts for invited visitors, created by command. A shared account would make the limit per user meaningless |
| D4 | Do visitors see each other's findings? | No, each account has its own |
| D5 | Interface language | English only |
| D6 | Repository | Stays private until the end; you decide then about publishing and a licence |

## E. Accounts and money (only you can do this)

| # | Needed | When |
|---|---|---|
| E1 | Anthropic Console account with prepaid credit, separate from the Pro plan | Before stage 3 |
| E2 | Voyage AI account and key | Before stage 3 |
| E3 | Total API budget for development: $150 maximum recommended | Before stage 3 |
| E4 | Server and domain | End of stage 3 |

After this list, approval is still needed at the end of every stage, for each run above $5, for the embedding model and for the full dataset.

## Risks

| Risk | Response |
|---|---|
| OCR of Khmer, Amharic, Arabic and Hindi scans may be poor | Record confidence, mark fields uncertain, report results per language |
| Embedding models may be weak in Amharic and Khmer | Measured in stage 4; keyword search is the second route |
| Scripts may render wrongly in PDFs | Render with a browser engine and Noto fonts, check pages as images, extract the text back and compare |
| Claude may refuse fraud questions | Count refusals separately, adjust the auditor framing on development questions |
| Pass marks may be missed, most likely in Khmer, Amharic and on scans | Report real numbers |
| The daily budget allows only about 12 Opus questions | Saved example answers; cheaper model if stage 5 shows equal quality |
| Cloud session ends during a long import | Repeatable import, work committed in small steps |

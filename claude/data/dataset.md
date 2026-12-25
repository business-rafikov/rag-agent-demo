# Sample dataset

Everything is invented. Story and decisions: [../decisions/003-open-questions.md](../decisions/003-open-questions.md). How to create and check it: [../dev/generator.md](../dev/generator.md).

## Files

| Folder in `dataset/documents/` | Files | Content |
|---|---|---|
| `invoices/` | 26 | PDF in 4 layouts, 6 of them scans without text |
| `einvoices/` | 14 | XML in 3 invented supplier formats |
| `delivery_notes/` | 20 | PDF, some with a remark in Russian by the site manager |
| `emails/` | 20 | Individually written |
| `contracts/` | 14 | 8 supplier, 2 employment, 2 lease, 2 sale; Word and PDF |
| `price_lists/` | 4 | Excel and CSV |
| `rules/` | 2 | One is outdated |
| `laws/` | 3 | In addition to the 100 files |

`dataset/database/company.sql` holds the 19 tables of the company.

Main language of the 100 files: English 24, French 15, Arabic 13, Russian 13, Chinese 11, Hindi 9, Khmer 8, Amharic 7. 32 files mix two languages.

## Answer key

In `evaluation/`: `answer_key.json`, the same as a readable table in `answer_key.md`, and `documents.json` with the values every file should contain. It has 25 problems, 10 harmless look-alikes, 7 untidy records and 2 hidden instructions.

## Not covered

- **No text was checked by a native speaker, in any language.**
- Only 2 employment, 2 lease and 2 sale contracts exist as files. The other agreements are only in the database.
- Handwriting is only imitated with a coloured font.
- A document has one page.

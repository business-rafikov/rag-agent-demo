# Dataset

Everything is invented. Story and decisions: [../decisions/003-open-questions.md](../decisions/003-open-questions.md). How to create and check it: [../dev/generator.md](../dev/generator.md).

## Files

| Folder in `dataset/documents/` | Files | Content |
|---|---|---|
| `invoices/` | 1,000 | PDF in 4 layouts, 154 of them scans without text |
| `einvoices/` | 500 | XML in 3 invented supplier formats |
| `delivery_notes/` | 700 | PDF, some with a remark in Russian by the site manager |
| `emails/` | 700 | 39 individually written, the others from 40 templates |
| `contracts/` | 100 | 36 supplier contracts and amendments, 36 employment, 17 lease, 11 sale; Word and PDF |
| `price_lists/` | 50 | Excel and CSV, most suppliers have an old and a new one |
| `rules/` | 10 | One is outdated; 4 are safety rules in the languages of the workers |
| `laws/` | 3 | In addition to the 3,060 files |

`dataset/database/company.sql` holds the 19 tables of the company. All files together have 128 MB; the largest has less than 2 MB.

The 103 files of the approved sample are part of it, unchanged. The automated tests use only them: `app/tests/files.txt`.

Main language of the 3,060 files: English 17%, Russian 16%, French 14%, Arabic, Chinese and Hindi 12% each, Khmer 10%, Amharic 8%. 904 files (30%) mix two languages.

## Answer key

In `evaluation/`: `answer_key.json`, the same as a readable table in `answer_key.md`, and `documents.json` with the values every file should contain. It has 99 problems, 38 harmless look-alikes, 20 untidy records and 5 hidden instructions.

## Not covered

- **No text was checked by a native speaker, in any language.**
- No file mixes three languages.
- Everyday e-mails repeat the same sentences with other names and numbers.
- Handwriting is only imitated with a coloured font.
- A document has one page.

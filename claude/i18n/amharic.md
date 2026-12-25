# Adding Amharic

Approved by the owner on 2026-12-25 and added to CLAUDE.md.

| Area | Finding (2026-12-25) |
|---|---|
| Keyword search | Works with our own preparation, less precise than other languages: [../decisions/004-language-search.md](../decisions/004-language-search.md) |
| OCR | Tesseract has an Amharic model |
| Fonts | Noto includes Ethiopic; left to right, no special layout |
| Embeddings | BGE-M3 finds Amharic passages, somewhat less often in first place than other languages: [../decisions/006-embedding-models.md](../decisions/006-embedding-models.md). On the sample, a right document was in the top 5 for all 4 Amharic questions: [../features/language-search.md](../features/language-search.md) |
| Dates | Ethiopia uses its own calendar (13 months, 7-8 years behind). Proposal: some documents show both dates; the import stores the converted date |
| Native check | None available, to be stated in the README |

OCR errors on clean computer-made images at 300 dpi: Hindi 0.2%, Arabic 0.6%, Chinese 2.3%, Khmer 3.8%, Amharic 4.4% of characters. Real scans will be worse.

## Effect on the plan

- File counts stay the same; the languages are spread over 8 instead of 7.
- Embedding comparison: 32 questions instead of 30, 4 per language.
- Final test: still 100 questions, 12-13 per language. Results by language become rougher.

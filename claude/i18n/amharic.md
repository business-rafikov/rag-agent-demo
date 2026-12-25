# Adding Amharic

Feasible. Status: requested by the owner; the CLAUDE.md wording below needs approval.

| Area | Finding (2026-12-25) |
|---|---|
| Keyword search | Works with our own preparation, less precise than other languages: [../decisions/004-language-search.md](../decisions/004-language-search.md) |
| OCR | Tesseract has an Amharic model |
| Fonts | Noto includes Ethiopic; left to right, no special layout |
| Embeddings | **Not confirmed** for Voyage or BGE-M3. Published studies report weaker Amharic retrieval without language-specific training. Tested in stage 4 before a model is chosen |
| Dates | Ethiopia uses its own calendar (13 months, 7-8 years behind). Proposal: some documents show both dates; the import stores the converted date |
| Native check | None available, to be stated in the README |

OCR errors on clean computer-made images at 300 dpi: Hindi 0.2%, Arabic 0.6%, Chinese 2.3%, Khmer 3.8%, Amharic 4.4% of characters. Real scans will be worse.

## Effect on the plan

- File counts stay the same; the languages are spread over 8 instead of 7.
- Embedding comparison: 32 questions instead of 30, 4 per language.
- Final test: still 100 questions, 12-13 per language. Results by language become rougher.

## Proposed changes to CLAUDE.md

1. Languages: "English, French, Arabic, Hindi, Russian, Chinese, Khmer and Amharic."
2. "7 languages" becomes "8 languages" everywhere.
3. "30 questions across all 7 languages" becomes "32 questions across all 8 languages".
4. "Check that Arabic (right-to-left), Hindi, Khmer and Amharic display correctly in PDFs."
5. "Test keyword search separately for Chinese, Khmer and Amharic."

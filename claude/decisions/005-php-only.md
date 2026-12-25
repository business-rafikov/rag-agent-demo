# 005: PHP only, no Python

**Decided by the owner on 2026-12-25.** All our code is PHP (plus Vue in the browser). PHP starts a few ready-made programs that are not written in Python.

| Task | Solution | Checked 2026-12-25 |
|---|---|---|
| Text, letter positions and page images from PDF | PDFium, a library called directly from PHP | Works, 16 ms for a test page |
| OCR | Tesseract | All 8 language models available |
| DOCX, XLSX, CSV | DOCX: read directly as XML, no library. XLSX, CSV: PhpSpreadsheet | Works with the sample |
| Email, XML | mail-mime-parser, built-in PHP | Installed, not tested in depth |
| Creating PDFs (generator only) | Chromium, called from PHP | See below |
| Simulating scans (generator only) | PHP image functions | Not tested |
| Embeddings | BGE-M3 in Ollama, called over HTTP | See below |

Chromium is needed only to generate the dataset, not to run the app.

## Creating PDFs: text recovered after reading the file back

| Method | Chinese | Khmer | Amharic | Arabic | Hindi |
|---|---|---|---|---|---|
| **Chromium** | 100% | 100% | 100% | 91% | 100% |
| LibreOffice | 100% | 83% | 100% | 85% | 100% |
| mPDF (pure PHP) | 100% | 34% | 100% | 57% | 60% |

mPDF pages look right, but their hidden text is damaged, so search and citations would fail. One page per method; the Arabic gap (joined letters, reading order) must be handled in the import.

## PDFium instead of Poppler

Poppler is GPL, which the licence rule in CLAUDE.md does not allow. PDFium (the PDF engine of Chrome) is BSD/Apache.

Text recovered from the Chromium test page: Chinese, Amharic and Hindi 100%, Khmer 99.5%. In Arabic, PDFium returned many words with reversed letters (26 of 60 words intact). Sorting the letters by position fixed it: 59 of 60. This correction becomes part of the import. A PDFium crash would stop PHP, so it runs only in the worker, one process per file.

The "Creating PDFs" table above was measured with Poppler and still decides which program creates the PDFs.

## BGE-M3 in Ollama, on 4 CPUs without a GPU

- Universal Declaration of Human Rights, 30 articles, between English and each of the other 7 languages, both directions: the right article was **always in the top 5**, and first in 93-100% of cases. Amharic and Arabic were the only ones below 100% for first place.
- This text is famous and small, so real documents will score lower. It does show that the model handles Amharic and Khmer.
- About 175 ms per short passage, 70 ms per question, 1.4 GB memory. The full dataset is expected to take a few hours once; the export file avoids repeating it.
- The official Ollama image is 8.7 GB, mostly NVIDIA libraries. Our own CPU-only image is 290 MB and ran BGE-M3.

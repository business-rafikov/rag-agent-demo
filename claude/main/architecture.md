# Architecture

Status: specification, not built. Agent and models: [ai.md](ai.md). Costs: [costs.md](costs.md). Limits and access: [security.md](security.md).

## Components (Docker Compose)

| Service | Image | Role |
|---|---|---|
| web | nginx | Static Vue build, proxy to app |
| app | php-fpm, Laravel | Login, API, agent loop, streamed answers (SSE) |
| worker | same image as app, plus PDFium and Tesseract | Queue: file reading, OCR, embeddings, Excel export |
| db | mariadb 12.3 plus Mroonga (own image) | All data, vectors, keyword index |
| models | Ollama (own CPU-only image) | Runs the embedding model, and a free agent model if one is chosen in `.env` |

No Python anywhere: see [../decisions/005-php-only.md](../decisions/005-php-only.md). Everything runs inside Docker; nothing is installed on the computer itself. Chromium is only in a separate generator image, which is not needed to run the app. Licences: [../legal/licenses.md](../legal/licenses.md). AI connector and models: [ai.md](ai.md).

```mermaid
flowchart LR
  B[Browser: Vue] -->|HTTPS, SSE| W[nginx] --> A[Laravel app]
  A -->|budget check, then call| C[Generic AI connector] --> M[Chosen AI system: paid API or local model]
  A -->|query embedding| E[Ollama: BGE-M3]
  A --> D[(MariaDB)]
  F[dataset/ read-only] --> Q[worker: read, OCR, chunk, embed] --> D
  G[generator/] --> F
  G --> K[evaluation/ answer key: never mounted or copied into images]
```

## Folders

- `app/`: the application, Laravel backend and Vue user interface.
- `docker/`: Docker images and their configuration.
- `dataset/`: the raw synthetic company documents. The import reads them and cannot change them.
- `embeddings/`: saved embeddings of the documents, compressed, in parts under 50 MB. A new installation loads them instead of computing them again.
- `generator/`: the PHP program that creates the dataset. Its code shows where the errors are planted, so the app has no access to it.
- `evaluation/`: the answer key and the test questions. The import, the agent and the web app have no access to it.
- `claude/`: project documentation: plans, decisions, costs, licences and progress.

## Pinned versions (checked 2026-12-25)

| Component | Version | Note |
|---|---|---|
| Laravel framework | 13.49.0 | |
| PHP | 8.5.14 | 8.6.1 exists but is new; move when all packages support it |
| Vue / Vite | 3.5.48 / 8.4.6 | |
| MariaDB | 12.3.4 | Current LTS, supported until June 2029. 13.x is not LTS |
| Node (build only) | 24.24.0 | Runs Vite, which turns the Vue source code into the JavaScript and CSS files that nginx serves to the browser. Used only while the Docker image is built; not part of the running app |
| nginx | 1.30.9 | Stable branch |
| Ollama | 0.40.26 | Embeddings, optional local agent model |
| phpoffice/phpword, phpspreadsheet | 1.4.0, 5.13.0 | DOCX, XLSX |
| zbateson/mail-mime-parser | 4.0.9 | .eml |
| laravel/ai | 1.7.0 | Agent loop and AI connections |
| pdfjs-dist | 6.5.438 | PDF view with highlights |

Exact dependency versions are fixed by lock files.

## Database schema

Three schemas in one MariaDB server, so access can be granted separately.

**company**: the audited company's own database, with its planted mess
- suppliers, supplier_aliases, products, orders, order_lines, invoices, invoice_lines, payments, cash_ledger
- properties, units, leases, sales
- employees, employment_contracts, timesheets, payroll, payroll_deductions, trainings

**docs**: produced by the import
- documents: path, sha256, type, date, valid_from, valid_to, version, language(s), supplier, property, employee, ocr_confidence, status
- pages: document, number, text, word coordinates (for highlighting)
- chunks: document, page, kind (clause, table, email, text), text
- search_text: InnoDB, words of all other languages and the Amharic columns (FULLTEXT)
- search_cjk_khmer: Mroonga table with chunk ID and text, rebuildable at any time
- embeddings: chunk, model, VECTOR. One table per model, so dimensions can differ
- doc_parties, doc_lines, doc_totals: extracted fields with source page, method (code or OCR) and an uncertain flag

**app**: the application
- users, conversations, messages, citations
- agent_runs, agent_steps (tool, input, documents, tokens, cost, time, error)
- budget_periods, budget_reservations, usage_counters
- findings (status, comment, approved_by), finding_evidence, saved_answers

Differences between documents are calculated when asked. The import never stores a detected error.

## Search

1. Apply metadata filters in SQL.
2. Vector search and keyword search, each top 30.
3. Merge by reciprocal rank fusion, then prefer the version valid on the relevant date and flag conflicts.

- Vector search uses exact comparison when any filter is set, and the vector index only without filters. Reason and measurements: [../decisions/001-database.md](../decisions/001-database.md).
- Chinese and Khmer keyword search uses Mroonga, Amharic uses our own preparation: [../features/language-search.md](../features/language-search.md).

## Citations

The model cites chunk IDs with an exact quote. Code checks that the chunk was returned in this run and that the quote is in the stored text (after Unicode and whitespace normalisation). Failed citations are removed and logged. PDFs open at the page with the stored coordinates highlighted; other formats open as an HTML view.

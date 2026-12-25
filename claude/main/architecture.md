# Architecture

Status: stage 1 proposal, waiting for approval. Agent and models: [ai.md](ai.md). Costs: [costs.md](costs.md). Limits and access: [security.md](security.md).

## Components (Docker Compose)

| Service | Image | Role | Runs on the public server |
|---|---|---|---|
| web | nginx | Static Vue build, proxy to app | yes |
| app | php-fpm, Laravel | Login, API, agent loop, streamed answers (SSE) | yes |
| worker | same image as app | Queue: import, embeddings, Excel export | yes, import disabled |
| db | mariadb 12.3 plus Mroonga (own image) | All data, vectors, keyword index | yes |
| extract | python | Text, tables, coordinates and OCR from files | no, import only |
| embed | python, BGE-M3 | Only if BGE-M3 wins the comparison | only if chosen |

Python is added to the stack because reading PDF coordinates, DOCX, XLSX and scans is far more reliable there than in PHP. It is never reachable from the browser.

```mermaid
flowchart LR
  B[Browser: Vue] -->|HTTPS, SSE| W[nginx] --> A[Laravel app]
  A -->|budget check, then call| C[Claude API]
  A -->|query embedding| E[Voyage API or local BGE-M3]
  A --> D[(MariaDB)]
  F[dataset/ read-only] --> X[extract: parse + OCR] --> Q[worker: chunk, embed] --> D
  G[generator/] --> F
  G --> K[evaluation/ answer key: never mounted or copied into images]
```

## Folders

- `app/` Laravel and Vue; `extract/` Python service; `docker/` images and config
- `generator/` seeded dataset generator. It knows the planted errors, so it is kept out of every image, like `evaluation/`.
- `dataset/`, `evaluation/`, `claude/` as defined in CLAUDE.md

## Pinned versions (checked 2026-12-25)

| Component | Version | Note |
|---|---|---|
| Laravel framework | 13.49.0 | |
| PHP | 8.5.14 | 8.6.1 exists but is new; move when all packages support it |
| Vue / Vite | 3.5.48 / 8.4.6 | |
| MariaDB | 12.3.4 | Current LTS, supported until June 2029. 13.x is not LTS |
| Node (build only) | 24.24.0 | |
| nginx | 1.30.9 | Stable branch |
| Python | 3.13.18 | |
| anthropic-ai/sdk (PHP) | 1.25.0 | |
| pdfjs-dist | 6.5.438 | PDF view with highlights |

Exact dependency versions are fixed by lock files. PyMuPDF is avoided because of its AGPL licence; Poppler and pdfplumber are used instead.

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

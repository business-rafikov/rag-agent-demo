# Architecture

Status: built. Agent and models: [ai.md](ai.md). Costs: [costs.md](costs.md). Limits and access: [security.md](security.md). Database schema: [database.md](database.md). How the components work together: [workflow.md](workflow.md). Diagram: [diagram.md](diagram.md).

## Components (Docker Compose)

| Service | Image | Role |
|---|---|---|
| web | nginx | Static Vue build, proxy to app |
| app | php-fpm, Laravel | Login, API, agent loop, streamed answers (SSE) |
| worker | same image as app, plus PDFium and Tesseract | Queue: file reading, OCR, embeddings, Excel export |
| db | mariadb 12.3 plus Mroonga (own image) | All data, vectors, keyword index |
| models | Ollama (own CPU-only image) | Runs the embedding model, and a free agent model if one is chosen in `.env` |

No Python anywhere: see [../decisions/005-php-only.md](../decisions/005-php-only.md). Everything runs inside Docker; nothing is installed on the computer itself. Chromium is only in a separate generator image, which is not needed to run the app. Licences: [../legal/licenses.md](../legal/licenses.md). AI connector and models: [ai.md](ai.md).

## Folders

- `app/`: the application, Laravel backend and Vue user interface.
- `docker/`: Docker images and their configuration. `docker/generator/` is the image that creates the dataset.
- `compose.yaml`: starts the demo. `compose.test.yaml`: runs the automated tests with a separate database.
- `dataset/`: the raw synthetic company documents. The import reads them and cannot change them.
- `embeddings/`: saved embeddings of the documents, compressed, in parts under 50 MB. A new installation loads them instead of computing them again.
- `generator/`: the PHP program that creates the dataset. Its code shows where the errors are planted, so the app has no access to it.
- `evaluation/`: the answer key and the test questions. The import, the agent and the web app have no access to it.
- `claude/`: project documentation: plans, decisions, costs, licences and progress.

## Where lists and settings are kept

Rules for this: [coding.md](coding.md).

| File in `app/config/` | Content |
|---|---|
| `providers.php` | AI systems: code, address and behaviour of each. How to add one: [ai.md](ai.md) |
| `languages.php` | Order of the languages, and the meaning of their settings |
| `languages/` | One file per language: name, script, direction, OCR model, class for keyword search, own number and date marks, words on forms, fixed messages. How to add one: [../i18n/languages.md](../i18n/languages.md) |
| `forms.php` | General rules for reading forms, such as the characters after a label. The words of each language are in `languages/` |
| `formats.php` | Structure of Word files and electronic invoices: names of XML elements and attributes |
| `reading.php` | Thresholds for recognising text, tables and values. Measured on the dataset |
| `documents.php` | Which folder of `dataset/` contains which document type |
| `company.php` | Company name, currency, prefixes of order and delivery note numbers |
| `agent.php` | Tools of the agent, and the tables it may read |
| `connector.php` | AI model of the agent: provider, key, prices |
| `limits.php` | Limits for questions, spending and requests |
| `tools.php` | Sizes and tolerances of the agent's tools |
| `embeddings.php` | Embedding model and its saved results |
| `search.php` | Weights and sizes of the search |
| `import.php` | Dataset folder, limits for files, version of the reading |
| `interface.php` | Sizes of lists, exports, passwords |
| `storage.php` | Transactions, lengths of stored texts, backup |

- **`app/app/Languages/`** reads the language list. `Keywords/` contains one class per kind of keyword search, `Custom/` classes for a single language, now only Amharic. `LanguageServiceProvider` creates the classes named in the configuration, which is Laravel's usual way for exchangeable parts. Search and import only loop over them and know no language.
- **`app/app/Import/Readers/`** contains one class per file format.
- **`app/app/Tools/`** contains one class per tool of the agent, **`app/app/Comparison/`** the comparison of an invoice with its order, contract and delivery note.
- The browser receives all names and labels from the backend. Its short copy of the enum values (`app/frontend/src/enums.js`) is compared with the PHP enums by a test.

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
| amaccis/php-stemmer | 3.2.0 | Interface to the Snowball library (Debian package `libstemmer0d`), which removes word endings for keyword search |
| phpoffice/phpspreadsheet | 5.13.0 | XLSX, CSV. DOCX files are read directly as XML; no library is needed |
| PDFium | from pypdfium2 5.16.0 | Reads PDF. Only the ready-made library is taken from this package, no Python |
| markdown-it | 15.2.1 | Shows formatted answers, HTML switched off |
| zbateson/mail-mime-parser | 4.0.9 | .eml |
| laravel/ai | 1.7.0 | Agent loop and AI connections |
| pdfjs-dist | 6.5.438 | PDF view with highlights |

Exact dependency versions are fixed by lock files.

## Search

1. Apply metadata filters in SQL.
2. Vector search and keyword search, each top 30.
3. Merge by reciprocal rank fusion. Codes such as order numbers have weight 3, meaning and each keyword list 1. Then prefer the version valid on the relevant date and flag drafts and other versions.

- Vector search compares the question with every passage (about 17 ms for 5,700 passages) and uses no vector index. Reason and measurements: [../decisions/001-database.md](../decisions/001-database.md).
- Keyword search in Asian spaceless languages (Chinese, Khmer) uses Mroonga, Amharic uses our own preparation, all others the Snowball library: [../features/language-search.md](../features/language-search.md).

## Citations

The model cites chunk IDs with an exact quote. Code checks that the chunk was returned in this run and that the quote is in the stored text (after Unicode and whitespace normalisation). Failed citations are removed and logged. PDFs open at the page with the stored coordinates highlighted; other formats open as an HTML view.

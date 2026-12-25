# Licences

Rule: see "Licensing and legal" in CLAUDE.md. Checked 2026-12-25 from package data unless marked *, which must be confirmed when the component is added. This is a technical check, not legal advice.

## Part of the app

| Component | Licence |
|---|---|
| Laravel, Vue, Vite, PhpSpreadsheet | MIT |
| Anthropic PHP SDK, pdf.js | Apache-2.0 |
| mail-mime-parser | BSD-2-Clause |
| PhpWord | LGPL-3.0: used unmodified as a separate library |
| PDFium | BSD-3-Clause and Apache-2.0, bundled parts under similar licences |

## Separate programs, models and fonts

| Component | Licence |
|---|---|
| MariaDB server | GPL-2.0, exception approved by the owner |
| Mroonga plugin | Reports itself as GPL. Runs inside MariaDB, so the MariaDB exception is applied to it; owner to confirm |
| Tesseract and its language models | Apache-2.0 |
| Ollama | MIT* |
| BGE-M3 | MIT |
| nginx, PHP | BSD-style*, PHP License* |
| Chromium (dataset generator only) | BSD-style, with parts under other open licences* |
| Noto fonts | OFL-1.1: may be embedded in documents, not sold alone |

## Rejected

| Component | Reason |
|---|---|
| Poppler, mPDF | GPL |
| PyMuPDF | AGPL |
| Jina v3, EmbeddingGemma | Not open source licences |

## Points to know

- The base Docker images contain standard Linux tools under GPL (for example the shell). They are separate programs and don't affect our code. If you ever pass on finished images instead of the Dockerfile, licence texts and source offers must go with them.
- Docker Engine is open source. Docker Desktop is a commercial product that larger companies must pay for*.
- Claude and Voyage are paid online services under their own terms, not code in the app.
- The dataset is invented by us. Names are checked for real namesakes before use.

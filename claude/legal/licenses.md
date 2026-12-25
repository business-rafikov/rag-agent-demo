# Licences

Rule: see "Licensing and legal" in CLAUDE.md. Checked 2026-12-25 from package data unless marked *, which must be confirmed when the component is added. This is a technical check, not legal advice.

## Part of the app

| Component | Licence |
|---|---|
| Laravel, Laravel AI SDK, Vue, Vite, PhpSpreadsheet and its helper packages | MIT |
| pdf.js | Apache-2.0 |
| mail-mime-parser | BSD-2-Clause |
| PhpWord | LGPL-3.0: used unmodified as a separate library |
| PDFium | BSD-3-Clause and Apache-2.0, bundled parts under similar licences |

## Separate programs, models and fonts

| Component | Licence |
|---|---|
| MariaDB server | GPL-2.0, exception approved by the owner |
| Mroonga plugin | Reports itself as GPL. Runs inside MariaDB, accepted by the owner under the same exception |
| Tesseract and its language models | Apache-2.0 |
| Ollama, with llama.cpp inside | MIT, confirmed from its source. The official Docker image also contains NVIDIA libraries under NVIDIA's own terms, so we build our own image without them |
| BGE-M3 | MIT |
| nginx, PHP | BSD-style*, PHP License* |
| Chromium (dataset generator only) | BSD-3-Clause, confirmed. The Debian package lists some parts under LGPL and GPL (for example FFmpeg). It runs as a separate program and is not part of the app |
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
- A paid AI API is an online service under its own terms, not code in the app. This includes the default provider.
- The dataset is invented by us. The names of the company, the country and all nine suppliers were searched on the web on 2026-12-25: no exact namesake was found. Names of people were not searched.

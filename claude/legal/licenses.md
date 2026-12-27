# Licences

Rule: see "Licensing and legal" in CLAUDE.md. Checked 2026-12-25 from package data unless marked *, which must be confirmed when the component is added. This is a technical check, not legal advice.

## Part of the app

| Component | Licence |
|---|---|
| Laravel, Laravel AI SDK, Vue, Vite, markdown-it, PhpSpreadsheet and its helper packages | MIT |
| pdf.js | Apache-2.0 |
| mail-mime-parser | BSD-2-Clause |
| PDFium | BSD-3-Clause and Apache-2.0, bundled parts under similar licences. The library file comes from the package pypdfium2 (its own code: Apache-2.0 or BSD-3-Clause); the licence texts are copied into the image |
| Nette packages (used by Laravel) | BSD-3-Clause or GPL; we use them under BSD-3-Clause |
| All other PHP packages in `composer.lock` | MIT, BSD-2-Clause, BSD-3-Clause or Apache-2.0, checked by script |

## Development only, not part of the app

| Component | Licence |
|---|---|
| Pint, PHPStan, Larastan, iamcal/sql-parser | MIT |
| PHPUnit | BSD-3-Clause |
| ESLint, its Vue plugin, Prettier and their helper packages | MIT, ISC, BSD, Apache-2.0, BlueOak-1.0.0 |
| GitHub actions `actions/checkout` and `actions/upload-artifact`, used only in the quality test on GitHub | MIT |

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
| Noto fonts, also the packages `@fontsource/*` in the user interface | OFL-1.1: may be embedded in documents, not sold alone |
| mariadb-client (in `worker`) | GPL, separate program, same exception as MariaDB |
| lightningcss, argparse (build tools) | MPL-2.0, PSF-2.0. Used only while the interface is built; not part of the app |

## Rejected

| Component | Reason |
|---|---|
| Poppler, mPDF | GPL |
| nxp/russian-porter-stemmer; wamania/php-stemmer | GPL; MIT, but needs `joomla/string` under GPL |
| PyMuPDF | AGPL |
| Jina v3, EmbeddingGemma | Not open source licences |

## Points to know

- The base Docker images contain standard Linux tools under GPL (for example the shell). They are separate programs and don't affect our code. If you ever pass on finished images instead of the Dockerfile, licence texts and source offers must go with them.
- Docker Engine is open source. Docker Desktop is a commercial product that larger companies must pay for*.
- A paid AI API is an online service under its own terms, not code in the app. This includes the default provider.
- The dataset is invented by us. The names of the company, the country and 42 of the 55 suppliers were searched on the web on 2026-12-25: no exact namesake was found. Not searched: the other 13 suppliers (invented Arabic, Indian, Chinese, Khmer and Ethiopian names), the properties added for the full dataset, and names of people.

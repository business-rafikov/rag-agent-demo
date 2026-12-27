# Approvals

| Date | Approved by owner |
|---|---|
| 2026-12-27 | Audits of security, quality and documents, repeated until nothing is found, with all fixes: [security.md](security.md#audits) |
| 2026-12-27 | MUST rules in [coding.md](coding.md#names-of-booleans): names of boolean columns and variables. The whole project was renamed |
| 2026-12-27 | The term "agent" instead of "assistant" everywhere |
| 2026-12-27 | Amounts in words for all languages; settings split into one file per topic and one per language |
| 2026-12-27 | Snowball library for word endings in all languages it knows: [language-search.md](../features/language-search.md#languages-with-spaces-between-words-snowball) |
| 2026-12-27 | MUST rule in [coding.md](coding.md#names-of-methods-and-functions): names of methods begin with a verb. The whole project was renamed |
| 2026-12-27 | New rule in [coding.md](coding.md#broken-results): no processing of broken results |
| 2026-12-26 | MUST rule in CLAUDE.md: branch names are readable, explain the purpose of the change and have the format `yyyymmdd-type-description` |
| 2026-12-26 | MUST rule in CLAUDE.md: every change in a separate branch with a pull request, which the owner reviews and merges manually. Replaces "All work goes to `main`" of 2026-12-25 |
| 2026-12-26 | The 100 test questions run on GitHub Actions with Claude Haiku 5.5; the owner buys $5 of credit and starts the runs |
| 2026-12-26 | No more test runs on GitHub Actions; the owner removed the keys: [qa.md](qa.md) |
| 2026-12-26 | The project is closed with the result of the final test: 89 of 100 |
| 2026-12-26 | Improve the agent and repeat the test with Claude Haiku 5.5 only, not Sonnet. Claude Code starts the runs |
| 2026-12-25 | Conclusions on free models are documented; no further tests with AI models for now |
| 2026-12-25 | `LICENSE` (proprietary, for review only) and the README sections "Project status" and "Licence" |
| 2026-12-25 | Code and security audits are repeated until nothing is found, fixes without asking. After that stages 7, 8 (full dataset) and 9 may be completed without further confirmation |
| 2026-12-25 | All coding rules are in [coding.md](coding.md) only; CLAUDE.md points to it. New rules: at most 3 nested levels, modern PHP and Vue standards |
| 2026-12-25 | Two MUST rules added to CLAUDE.md: enums for fixed lists of values; Laravel's own classes instead of raw SQL |
| 2026-12-25 | Lists such as languages and AI providers are kept once, in configuration files. Languages that need their own code have a separate folder |
| 2026-12-25 | Limits and other numbers are settings: `.env` with a default in the PHP configuration. Ready-made Laravel functions are used instead of own code |
| 2026-12-25 | After these changes the next build steps may continue |
| 2026-12-25 | Sample dataset approved; stages 3-6 may be built in one go |
| 2026-12-25 | Code is allowed. Stage 2 (sample dataset) starts |
| 2026-12-25 | All work goes to `main` as multiple commits |
| 2026-12-25 | A PostgreSQL-based solution may be proposed if MariaDB is risky (see decisions/001) |
| 2026-12-25 | Costs are documented in main/costs.md |
| 2026-12-25 | MariaDB 12.3; Mroonga for Chinese and Khmer, our own code for Amharic (decisions/001 and 004) |
| 2026-12-25 | No code until all open decisions (decisions/003) are settled and the owner allows it |
| 2026-12-25 | Dataset and story: group A in decisions/003 |
| 2026-12-25 | PHP only (decisions/005) |
| 2026-12-25 | No paid AI calls until there is a budget |
| 2026-12-25 | Workflow (main/workflow.md): model download at first start, use during the import, answers shown after the citation check, keyword-only search without Ollama, backup and restore commands |
| 2026-12-25 | Mroonga (GPL) accepted; embeddings saved in the repository; default limits; stages and "no public demo" updated in CLAUDE.md |
| 2026-12-25 | Generic AI connector, Claude as default setting but not tested yet; financial limits in .env; dataset generator hidden from the app |
| 2026-12-25 | Licence and legal rules added to CLAUDE.md; MariaDB (GPL) accepted |
| 2026-12-25 | Test rules, work order, login and limits (decisions/003) |
| 2026-12-25 | Amharic is the eighth dataset language; CLAUDE.md updated |

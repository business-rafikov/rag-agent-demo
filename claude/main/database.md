# Database schema

Status: built. `company` is created from `dataset/database/company.sql`, `docs` and `app` by the migrations in `app/database/migrations/`. Why MariaDB: [../decisions/001-database.md](../decisions/001-database.md).

One MariaDB server with four schemas, so access can be granted separately. The agent's read-only access is described in [security.md](security.md).

| Schema | Content | Filled by |
|---|---|---|
| `company` | The audited company's own records | Dataset |
| `docs` | Text and data read from the documents | Import |
| `app` | Users, conversations, agent runs and findings | Application |
| `agent` | Views only, no data: what SQL written by the AI model can read | Created at each start |

## company

The records contain the errors and gaps planted in the dataset.

Purchasing and money:

- `suppliers`: companies that deliver materials and services.
- `supplier_aliases`: other names and spellings of a supplier, also in other scripts.
- `products`: materials and services that are bought.
- `orders`: orders placed with suppliers.
- `order_lines`: products, quantities and prices of each order.
- `invoices`: invoices received from suppliers.
- `invoice_lines`: products, quantities and prices of each invoice.
- `payments`: payments made and received, with the payment method.
- `cash_ledger`: the cash book, every recorded cash movement.

Property:

- `properties`: buildings the company builds or manages.
- `units`: single apartments in a property.
- `leases`: rental agreements, with tenant, period and rent.
- `sales`: apartment sales, with buyer, date and price.

Employees:

- `employees`: people who work for the company.
- `employment_contracts`: agreed terms of each employee, such as period and pay rate.
- `timesheets`: hours worked, including overtime.
- `payroll`: wages calculated and paid per period. Wages are recorded only here, not in `payments`.
- `payroll_deductions`: amounts taken from a wage, with the reason.
- `trainings`: safety training completed by each employee.

## docs

- `documents`: one row per file: path, hash (sha256), type, date, validity period, version, languages, supplier, property, employee, OCR confidence and import status.
- `pages`: text of each page, with word positions for highlighting.
- `chunks`: passages of a document, the unit that is searched and cited: page, kind (clause, table, email or text) and text.
- `search_text`: keyword index for languages that put spaces between words, including the words without endings (`stems`) and the prepared Amharic columns (InnoDB, FULLTEXT).
- `search_asian_spaceless`: keyword index for Asian languages written without spaces between words, now Chinese and Khmer. It indexes short groups of neighbouring characters (n-grams) and uses Mroonga. It can be rebuilt from `chunks` at any time.
- `embeddings_bge_m3`: the embedding of each passage (VECTOR). Each embedding model gets its own table, because the number of dimensions can differ. It has no vector index: [../decisions/001-database.md](../decisions/001-database.md). The import deletes an embedding together with its passage.
- `doc_parties`: people and companies named in a document, with their role.
- `doc_lines`: products, quantities and prices read from a document.
- `doc_totals`: totals, order number, delivery note number and service period read from a document.
- `import_state`: small notes of the import, such as the number of files, how many are still to be read, and the hash of the company records.

Every row in `doc_parties`, `doc_lines` and `doc_totals` also stores the source page, the method (code or OCR) and whether the value is uncertain (`is_uncertain`).

Differences between documents are calculated when asked. The import never stores a detected error.

## app

Conversations:

- `users`: accounts that can log in.
- `conversations`: chats of a user.
- `messages`: questions and answers in a conversation. `is_simulated` marks answers of the simulated provider.
- `citations`: sources of an answer: file, passage and exact quote with translation, or table and record.

Agent runs and limits:

- `agent_runs`: one row per question: model, total tokens, cost, time and errors.
- `agent_steps`: each step of a run: tool, input, documents used, tokens, cost, time and error.
- `budget_periods`: spending per day and month, compared with the limits.
- `budget_reservations`: the highest possible cost, reserved before each AI call and replaced by the real cost afterwards.
- `usage_counters`: number of requests per user and per IP address, by minute and by day.

Findings:

- `findings`: possible violations, with status, comment and the user who approved or rejected them.
- `finding_evidence`: passages and records that support a finding.
- `exports`: Excel exports and whether the file is ready.

Technical tables of Laravel: `sessions`, `cache`, `cache_locks`, `jobs`, `migrations`.

## agent

One view for each table of `company`, and `documents`, `doc_parties`, `doc_lines` and `doc_totals` with the columns that are useful for questions. The text of documents is not included; it is read with the other tools.

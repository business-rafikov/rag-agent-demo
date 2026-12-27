# Workflow: how the components work together

This file describes the order of events, from installation to reinstallation. Details are in the linked files.

## Who does what

- **Browser:** shows the user interface. It talks only to `web`.
- **`web`** (nginx): delivers the user interface and passes all other requests to `app`.
- **`app`** (Laravel): login, limits, agent, tools, checks of answers. The only component that talks to the AI system.
- **`worker`** (Laravel, same code as `app`): slow work in the background, such as reading files, OCR and Excel export.
- **`db`** (MariaDB): stores everything. Used by `app` and `worker`.
- **`models`** (Ollama): turns text into embeddings for `app` and `worker`. It can also run a free agent model.
- **AI system:** answers questions. A paid provider on the internet, or a free model in `models`.

Only `web` can be reached from outside Docker.

## 1. Installation

1. The person installs Docker and downloads the repository. Nothing else is installed on the computer.
2. The person may copy `.env.example` to `.env` and enter an AI key. Without this file the default settings are used, and without a key the app starts but makes no AI calls: [ai.md](ai.md).
3. If a paid provider is used, its account is prepared first: [security.md](security.md), "AI configuration".
4. The person runs `docker compose up`.

Docker then downloads or builds the images. While building `web`, Node turns the Vue source code into finished browser files. An internet connection is needed for this step.

## 2. First start

1. `db` starts with an empty storage volume and creates the schemas and separate accounts with limited rights: [database.md](database.md).
2. `models` starts and downloads BGE-M3 (about 1.2 GB) into its own volume, if it is not there yet.
3. `worker` waits for `db`, creates the tables and loads the audited company's records from `dataset/` into the `company` schema.
4. `worker` starts the import described below. It loads the saved embeddings, so this needs no AI cost.
5. `app` and `web` become available without waiting for the end of the import. The user interface shows how many documents are ready.
6. The person creates the first user with the command below. There is no registration page. The password is shown once.

```bash
docker compose exec app php artisan demo:user anna --admin
```

## 3. Import of documents

`worker` handles each file in `dataset/` separately:

1. It calculates the file's hash. If the file is unchanged since the last import, it is skipped.
2. It reads the text: PDF with PDFium, scans with Tesseract (OCR), Word, Excel, email and XML files with PHP libraries.
3. It stores the document's details and the text of each page with word positions.
4. It splits the text into passages, such as a clause, a table or an email.
5. It copies parties, products, quantities, prices and totals into database tables and marks uncertain values.
6. It saves everything belonging to the file in one database transaction. If something fails, nothing of this file is stored.

After all files:

7. It connects the product lines of the documents with the products of the company.
8. It fills the search table for Chinese and Khmer, because Mroonga cannot take part in a transaction: [../features/language-search.md](../features/language-search.md).
9. It gets the embedding of each new passage: from `embeddings/` if saved there, otherwise from `models`.

A damaged file is marked as failed with its error, and the import continues with the next one. If the import is interrupted, the next start continues with the files that are missing.

Until the products are connected, the page shows a warning that answers can be incomplete, also when documents are read again after an update.

## 4. Login

1. The browser loads the user interface from `web`.
2. The user enters name and password. `app` checks them in `db` and opens a session.
3. The user sees the chat, filters, example questions and the "synthetic data" label.

## 5. A question and its answer

**Checks before any AI call**

1. The browser sends the question and the chosen filters through `web` to `app`.
2. `app` checks login, question length, conversation length and the number of requests per minute and per day. If a limit is reached, the user sees a message and nothing else happens.
3. `app` cleans the text and starts a record of the run.

Then one small AI call decides whether the question concerns the company. If not, the user gets a fixed sentence and the agent does not start.

**Agent steps, repeated until the answer is ready**

4. `app` checks the off switch and the budget, and reserves the highest possible cost of the next call in `db`.
5. `app` sends the instructions, the conversation, the question and the list of tools to the AI system.
6. The AI system replies with a tool request or with the answer. `app` replaces the reserved cost with the real cost.
7. If a tool is requested, `app` checks the request and runs the tool itself:
   - `search_documents`: `models` turns the search words into an embedding, `db` searches by meaning and by keyword, `app` merges both lists.
   - `get_document`: `app` reads a stored page or document from `db`.
   - `query_database`: `db` runs one checked read-only query.
   - `compare_documents`: `app` compares extracted values, for example of an invoice and a contract.
   - `calculate`: `app` does the arithmetic.
   - `save_finding`: `app` stores a proposal for the user to approve. Offered only after the button "Record as finding".
8. The browser shows which tool was used and what was found. The result goes back to the AI system as data, and the next step begins at 4.

The AI system never reaches the database or the files. It can only ask `app` to run a tool.

**Finishing**

9. `app` checks that every cited passage was really found in this run and that every quote matches the stored text. Wrong citations are removed. An answer for which nothing was read is not shown, and Markdown that is not permitted is removed.
10. The checked answer is streamed to the browser. Until then the user sees the agent's steps.
11. `app` stores the answer, citations, tokens, cost and time.

If the evidence is missing, the answer is "not found in the available documents".

## 6. Opening a source

1. The user clicks a citation, and the browser asks `app` for the document.
2. `app` sends the original file from `dataset/` and the position of the passage.
3. The browser opens the PDF at the right page and highlights the passage. Other formats are shown as a web page prepared by `app`.

## 7. Findings

1. The user presses "Record as finding" below the last answer. `app` sends a fixed question, and only now the agent can use `save_finding`. It searches the evidence again and proposes the possible violations.
2. The user approves, rejects or comments on it. Only then does `app` save it as a finding.
3. For an Excel export, `app` gives the task to `worker`. The browser offers the file when it is ready.

## 8. When something does not work

- **Budget used up, AI switched off or no key:** no AI calls. The user sees a clear message and can open the saved answers to the example questions.
- **AI system slow or unavailable:** one retry if the limit for the question allows it, then a message. If it is unknown whether a call was charged, the reserved cost stays counted.
- **Agent repeats itself or reaches the step limit:** `app` stops the run and says that the answer is incomplete.
- **`models` unavailable:** search uses keywords only, and the user is told so.
- **`db` unavailable:** the app shows an error page. Nothing works without it.
- **`worker` stopped:** chat keeps working; import and export wait.

## 9. Daily operation

- **Stop and start:** `docker compose stop` and `docker compose up`. All data stays in the Docker volumes. The import finds only unchanged files and ends quickly.
- **Changed settings:** edit `.env`, then run `docker compose up` again. This is also how the AI system is switched.
- **Monitoring:** the admin page shows agent runs, errors, cost and remaining budget.
- **Changed documents:** at the next start, or with `docker compose exec worker php artisan demo:import`, `worker` imports only new and changed files. Data of deleted files is removed.
- **Saving embeddings:** after new documents are imported, `docker compose exec worker php artisan demo:save-embeddings` writes their embeddings to `embeddings/`, so that they can be added to the repository.

Import, embedding and tests can never be started from the browser.

## 10. Update to a new version

1. The person makes a backup, downloads the new version and runs `docker compose up --build`.
2. Docker rebuilds only the images that changed.
3. `worker` adapts the tables to the new version. Existing data is kept.
4. If the reading of files has changed, the affected documents are imported again.
5. A new embedding model is never installed silently: all embeddings must be recomputed, and the owner must approve this.

## 11. Backup

Users, conversations, findings, comments and the record of spending exist only in the `app` schema in `db`. They are not in the repository. Save them to a file:

```bash
docker compose exec -T worker php artisan demo:backup > backup.sql
```

Restore them; this replaces the present users, conversations and findings:

```bash
docker compose exec -T worker php artisan demo:backup --restore < backup.sql
```

The file contains encrypted passwords and all questions. Keep it private and never commit it.

Everything else can be rebuilt from the repository.

## 12. Reinstallation

**Read this first:**

- **Conversations and findings can be lost.** They are not in the repository. If the Docker volumes are deleted without a backup, users, conversations, findings and comments are gone for good.
- **The spending counters can be lost too.** Without a restored backup they start again at zero, so the app could spend the full daily and monthly budget a second time. Only the spend limit in the provider's account still counts the earlier costs, so it must be set: [security.md](security.md), "AI configuration".
- **`.env` is not in the repository.** Keep a copy, because it contains the AI key and all limits.
- **Nothing else is lost.** Documents, company records and saved embeddings come from the repository again.

**On the same computer, keeping the data:** remove the containers with `docker compose down` and run `docker compose up --build`. The volumes stay, so nothing is lost.

**From zero, or on another computer:**

1. Make a backup (section 11) and copy `.env`.
2. On the old computer, `docker compose down --volumes` deletes all stored data for good.
3. Repeat the installation from step 1. Tables, records, documents and saved embeddings are loaded again from the repository.
4. Restore the backup. Without one, create a new user.

## 13. Creating the dataset

This happens only during development, never during installation or use.

1. The generator runs in its own image, with Chromium for creating PDFs. It is not started by `docker compose up`.
2. From a fixed number it creates the same company history every time, then the documents and records in `dataset/`.
3. It writes the list of planted errors to `evaluation/`.
4. The tests compare the agent's answers with `evaluation/`. They run outside the app, which never sees this folder.

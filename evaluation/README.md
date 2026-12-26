# Evaluation

Answer key, test questions and scripts that measure quality. The app has no access to this folder; it is not in any image and never mounted into the demo.

- `answer_key.json`, `answer_key.md`: every planted problem, harmless case and mess.
- `documents.json`: the correct values of every document.
- `search_questions.json`: 32 development questions for search, and single words for the keyword test. They are not the final test questions.
- `test_questions.json`: the 100 final test questions. Never use them to improve the system.
- `development_questions.json`: 42 separate questions for improving the agent. `QUESTION_SET=development` selects them. The final 100 are only for measuring.
- `results/`: `haiku_final.md` is the final result with a reading of the wrong answers; `haiku_first_run.md` and `haiku_second_run.md` are the earlier runs; the other files are answers as the app gave them, two of them from stopped runs with a free model. Conclusions: [../claude/decisions/007-agent-model.md](../claude/decisions/007-agent-model.md).
- `scripts/`: run in their own container, while the demo is running and all documents are imported.

## Values read during import

```bash
docker run --rm --network rag-agent-demo_default -v "$PWD/evaluation:/evaluation:ro" --entrypoint php rag-agent-demo-worker /evaluation/scripts/import.php
```

## Search

```bash
sh evaluation/scripts/search.sh
```

It sends only the questions to the app and compares the results with the right documents afterwards. The app never receives the right answers.

## Embedding models

`compare_models.php` compares models that are installed in the container `models`:

```bash
docker run --rm --network rag-agent-demo_default -v "$PWD/evaluation:/evaluation:ro" --entrypoint php rag-agent-demo-worker /evaluation/scripts/compare_models.php "bge-m3"
```

## The 100 test questions

40 ask for a list of problems, 40 for one fact, and 20 cannot be answered from the documents. The right answers are not written down twice: lists come from the answer key, facts from an SQL query or a value that must stand in the named document.

1. Prove that the right answers are right, after every change of the dataset:

```bash
docker run --rm --network rag-agent-demo_default -v "$PWD/evaluation:/evaluation:ro" --entrypoint php rag-agent-demo-worker /evaluation/scripts/check_questions.php
```

2. Let the app answer. This calls the AI model that is set in `.env`; a paid model costs money. If it is interrupted, start it again and it continues.

```bash
sh evaluation/scripts/answers.sh with_documents rag-agent-demo
```

```bash
sh evaluation/scripts/answers.sh without_documents rag-agent-demo --without-documents
```

Both runs can also be done on a computer of GitHub, without Docker on your own computer: see "Test on GitHub" below. **Stopped by the owner on 2026-12-26; do not start it there:** [qa.md](../claude/main/qa.md#quality-test).

3. Print the table of results:

```bash
docker run --rm --network rag-agent-demo_default -v "$PWD/evaluation:/evaluation:ro" --entrypoint php rag-agent-demo-worker /evaluation/scripts/results.php "With documents=/evaluation/results/with_documents.jsonl" "Without documents=/evaluation/results/without_documents.jsonl"
```

Read the answers that are marked as a false alarm: a harmless case that is correctly explained as harmless is not one.

## Test on GitHub

`.github/workflows/quality-test.yml` starts the demo on a temporary computer of GitHub, asks questions with a Claude model and offers the answers as a file to download. It changes nothing in the repository. It runs only when somebody starts it by hand.

1. Create a key for this test only. Save it in the repository under **Settings → Secrets and variables → Actions → New repository secret**, with the name `AI_API_KEY`.
2. Open **Actions → Quality test → Run workflow**. Choose the number of questions, the question set and the model. Start with 5 questions and check the cost in the summary of the run.
3. Download the file with the answers from the page of the run, under **Artifacts**. It is named after model, question set and number of the run, and GitHub deletes it after 90 days. To keep it, add it to `results/` with a pull request.
4. Delete the key at the provider and the secret in GitHub.

The app stops AI calls at $4 per run. Every new run starts with an empty budget, so the credit bought at the provider is the final limit: keep automatic reload off. Anybody who can change this repository can use the secret.

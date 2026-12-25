# Evaluation

Answer key, test questions and scripts that measure quality. The app has no access to this folder; it is not in any image and never mounted into the demo.

- `answer_key.json`, `answer_key.md`: every planted problem, harmless case and mess.
- `documents.json`: the correct values of every document.
- `search_questions.json`: 32 development questions for search, and single words for the keyword test. They are not the final test questions.
- `scripts/`: run in their own container, while the demo is running and all documents are imported.

## Values read during import

```bash
docker run --rm --network rag-agent-demo_default -v "$PWD/evaluation:/evaluation:ro" --entrypoint php rag-agent-demo-worker /evaluation/scripts/import.php
```

## Search

`search_input.php` prints only the questions. They go to `php artisan demo:search --mode=all` (or `meaning`, `keywords`) in the worker, and `search.php` compares the results with the right documents. The app never receives the right answers.

## Embedding models

`compare_models.php` compares models that are installed in the container `models`:

```bash
docker run --rm --network rag-agent-demo_default -v "$PWD/evaluation:/evaluation:ro" --entrypoint php rag-agent-demo-worker /evaluation/scripts/compare_models.php "bge-m3"
```

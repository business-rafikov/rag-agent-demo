# Automated tests

Overview of all checks: [../main/qa.md](../main/qa.md).

They use a separate, empty database and scripted AI replies, so they cost nothing and do not touch the demo. Before the tests it imports the 103 files named in `app/tests/files.txt` with real OCR, which takes about a minute; the company database is the complete one.

```bash
docker compose -f compose.test.yaml run --rm --build tests
```

This first checks the PHP style and types, then runs the tests. The style of the frontend:

```bash
docker compose -f compose.test.yaml run --rm --build frontend
```

Remove the test database afterwards:

```bash
docker compose -f compose.test.yaml down
```

- `AgentTest`: answers, citations, invented sources, step limit, repeated calls, hidden instructions, findings.
- `SpendingTest`: cost calculation, reservations, parallel requests, off switch, missing prices, provider failures.
- `PaidStepsTest`: with the default paid model and limits, the agent can search several times and always has money for its answer. The provider is imitated.
- `AccessTest`: login, rights of the database accounts, forbidden SQL, request limits, no access to the answer key.
- `ConfigurationTest`: every language is complete and its OCR model installed; a new language or provider needs only configuration; the browser uses the same values as the enums; names of boolean columns.
- `CodeRulesTest`: depth of nested code. Rules: [../main/coding.md](../main/coding.md).
- `DocumentsTest`: import, search, highlighting, saved answers.

Quality measurements with the 100 questions are separate, also with a free model; the command `demo:ask` answers questions from a file without the browser: [../../evaluation/README.md](../../evaluation/README.md).

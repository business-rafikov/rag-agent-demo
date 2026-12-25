# Automated tests

They use a separate, empty database and scripted AI replies, so they cost nothing and do not touch the demo. The first start takes about a minute, because the sample is imported with real OCR.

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
- `AccessTest`: login, rights of the database accounts, forbidden SQL, request limits, no access to the answer key.
- `ConfigurationTest`: every language is complete and its OCR model installed; a new language or provider needs only configuration; the browser uses the same values as the enums.
- `CodeRulesTest`: depth of nested code. Rules: [../main/coding.md](../main/coding.md).
- `DocumentsTest`: import, search, highlighting, saved answers.

Quality measurements are separate: [../../evaluation/README.md](../../evaluation/README.md).

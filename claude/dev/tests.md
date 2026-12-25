# Automated tests

They use a separate, empty database and scripted AI replies, so they cost nothing and do not touch the demo. The first start takes about a minute, because the sample is imported with real OCR.

```bash
docker compose -f compose.test.yaml run --rm --build tests
```

```bash
docker compose -f compose.test.yaml down
```

- `AgentTest`: answers, citations, invented sources, step limit, repeated calls, hidden instructions, findings.
- `SpendingTest`: cost calculation, reservations, parallel requests, off switch, missing prices, provider failures.
- `AccessTest`: login, rights of the database accounts, forbidden SQL, request limits, no access to the answer key.
- `DocumentsTest`: import, search, highlighting, saved answers.

Quality measurements are separate: [../../evaluation/README.md](../../evaluation/README.md).

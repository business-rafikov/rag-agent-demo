# Multilingual document auditor

A demo of an AI agent that answers questions about the documents and the database of a company, in 8 languages, with sources that can be checked.

**All data is synthetic.** The company, people, suppliers, addresses, tax and bank numbers, the country and its laws are invented. Any similarity to real ones is accidental.

## What it does

The user is an auditor who reviews a construction and real estate group after a change of ownership. The old management left about 3,060 documents and a database, with planted errors and violations.

- The user asks in plain language: "Which invoices charge more than the contract price?"
- The agent searches documents by meaning and keywords, queries the database, compares invoices with contracts and delivery notes, and calculates in code.
- Code checks every quoted source. A click opens the document with the passage highlighted.
- It reports a "possible violation" with evidence, never guilt. The user approves, rejects and exports findings.
- If there is no evidence, it says "not found in the available documents".

Languages: English, French, Arabic, Hindi, Russian, Chinese, Khmer, Amharic. **None of the texts was checked by a native speaker**, neither in the documents nor in the questions, answers or fixed messages.

## Start

You need Docker, 8 GB of memory and about 10 GB of disk space.

```bash
docker compose up
```

Then open http://localhost:8080. The first start downloads the embedding model (1.2 GB) and reads all documents with text recognition for scans, which took 12 minutes on 4 processor cores. The page shows the progress and can be used meanwhile.

Create a user; the password is shown once:

```bash
docker compose exec app php artisan demo:user anna --admin
```

Without an AI key the app shows prepared answers to the example questions. To ask your own questions, copy `.env.example` to `.env` and set a paid provider or a free local model. Small free models answer slowly and often wrongly: [claude/main/ai.md](claude/main/ai.md). Spending limits are set in the same file: [claude/main/security.md](claude/main/security.md).

## Technology

Laravel, Vue, MariaDB with vector search and Mroonga, BGE-M3 embeddings on the local computer, Tesseract for scans. The AI provider is chosen in `.env`; paid and free local models are interchangeable. How the parts work together: [claude/main/architecture.md](claude/main/architecture.md).

## Measured results

| Part | Result on the full dataset |
|---|---|
| Values read from contracts, PDF and electronic invoices, delivery notes, price lists, rules, laws | all correct |
| Values read from e-mails | 2,097 of 2,100 |
| Values read from scanned invoices, good quality | 2,046 of 2,288 (89%) |
| Search: a right document in the top 5 | 29 of 32 development questions |
| **Answers of the agent** | **Not fully tested, see below** |

**Scans:** tested only with good scans that are slightly tilted, by up to 1.4 degrees, with light blur and noise. Folds, shadows, weak ink, stamps over the text, handwriting and phone photos were not tested; expect more mistakes with them.

**The quality of the answers is not proven.** 100 test questions with known answers are ready, but the test was stopped after 11 of them. It used a small free AI model, which gave 1 correct answer out of 11 and needed over 2 minutes per question. No paid model has been tried. So the pass marks of the project (85% correct answers, 95% valid citations, 80% of the planted problems found) are neither reached nor disproved. Not measured either: results by language, and results without documents. Details: [007-agent-model.md](claude/decisions/007-agent-model.md).

## Documentation

| Topic | File |
|---|---|
| Present state and open problems | [progress.md](claude/main/progress.md) |
| Architecture, diagram, order of events | [architecture.md](claude/main/architecture.md), [diagram.md](claude/main/diagram.md), [workflow.md](claude/main/workflow.md) |
| Database tables | [database.md](claude/main/database.md) |
| AI models and settings, costs | [ai.md](claude/main/ai.md), [costs.md](claude/main/costs.md) |
| Security and spending limits | [security.md](claude/main/security.md) |
| Dataset | [dataset.md](claude/data/dataset.md) |
| Presentation in two minutes | [demo.md](claude/main/demo.md) |
| Tests, quality measurements | [tests.md](claude/dev/tests.md), [evaluation/README.md](evaluation/README.md) |
| Licences of other components | [licenses.md](claude/legal/licenses.md) |

## Project status

- **May be incomplete:** the project is developed without external financing and for demonstration purposes, so parts of
  the code may be missing or unfinished.
- **Legal status not verified:** parts of the code were written with AI tools. The subscription plans used for this do not
  include indemnification, and the code has not been checked with external scanners, for example for its origin or
  licences.

## Licence

This software is proprietary, not open source. See [`LICENSE`](LICENSE) for what reviewers may do with it.

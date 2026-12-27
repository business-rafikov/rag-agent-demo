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
| Search: a right document in the top 5 | 28 of 32 development questions |

**Scans:** tested only with good scans that are slightly tilted, by up to 1.4 degrees, with light blur and noise. Folds, shadows, weak ink, stamps over the text, handwriting and phone photos were not tested; expect more mistakes with them.

How often the agent answers correctly: [Level of correctness](#level-of-correctness).

## Documentation

| Topic | File |
|---|---|
| Present state and open problems | [progress.md](claude/main/progress.md) |
| Architecture, diagram, order of events | [architecture.md](claude/main/architecture.md), [diagram.md](claude/main/diagram.md), [workflow.md](claude/main/workflow.md) |
| Database tables | [database.md](claude/main/database.md) |
| AI models and settings, costs | [ai.md](claude/main/ai.md), [costs.md](claude/main/costs.md) |
| Security and spending limits | [security.md](claude/main/security.md) |
| Desired security for production, not built | [security-desired.md](claude/main/security-desired.md) |
| Solutions that look strange, with reasons | [strange-solutions.md](claude/main/strange-solutions.md) |
| Quality assurance | [qa.md](claude/main/qa.md) |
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

## Level of correctness

**89 of 100 test questions were answered correctly**, in 8 languages, with Claude Haiku 5.5, the cheapest Claude model (2026-12-26).

| Measure | Result | Pass mark | Reached |
|---|---|---|---|
| Correct answers | 89% | 85% | Yes |
| Planted problems found | 98 of 99 | 80% | Yes |
| Valid citations | 495 of 496 | 95% | Yes |
| False alarms | 12% | under 10% | **No** |
| Questions without an answer end as "not found" | 19 of 20 | all 20 | **No** |
| Correct without access to the documents, older run | 20% | - | - |
| Average time and cost per question | 10 s, $0.0025 | - | - |

- **By kind:** one fact 40 of 40, lists of problems 30 of 40, no answer in the documents 19 of 20.
- **By language:** English 13 of 13, Amharic 13 of 13, French 11 of 12, Arabic 11 of 12, Khmer 11 of 12, Chinese 11 of 13, Hindi 10 of 12, Russian 9 of 13.
- **Counted strictly by code:** one missing or extra entry makes a list wrong. The AI that built the app read the wrong answers and finds 6 of the 11 acceptable; no independent person has checked this.
- **Can be slightly too good:** the app was improved after two earlier runs of the same questions (65% and 70%), so their mistakes were known.
- **Weakest point:** long lists of problems can be incomplete. Always check them against the documents.

Details and every wrong answer: [haiku_final.md](evaluation/results/haiku_final.md).

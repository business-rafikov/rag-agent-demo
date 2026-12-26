# Quality assurance

What is checked, how, and what is not. Commands are in the linked documents. Results: [README](../../README.md#level-of-correctness).

## Quality test

**Do not start `.github/workflows/quality-test.yml`.** The owner stopped all test runs on GitHub Actions and removed the keys on 2026-12-26.

- **Open problem:** after a run, the workflow pushes the answers straight to `main`. This breaks the rule that every change goes through a pull request which the owner reviews and merges. The correction is in [pull request 5](https://github.com/business-rafikov/rag-agent-demo/pull/5): the answers become a file to download, and the workflow can only read the repository.
- It never starts by itself: not after a push, not for a pull request, only by hand under "Actions".
- Merging the correction does not permit new runs. That needs a new decision of the owner.

**What it does:** starts the complete demo, waits for the import, asks questions with a real AI model and compares the answers with the known right ones. The same test can run on any computer with Docker: [evaluation/README.md](../../evaluation/README.md). With a paid model it costs money (Claude Haiku 5.5: about $0.25 for 100 questions, [costs.md](costs.md)); above $5 the owner must agree first.

| Part | Content |
|---|---|
| Final test | 100 questions in 8 languages: 40 lists of problems, 40 facts, 20 that the documents cannot answer. Only for measuring, never for improving the app |
| Development questions | 42 separate questions for improving the agent |
| Scoring | By code (`results.php`), no AI model judges. One missing or extra entry makes a list wrong |
| Right answers | Not written down twice: they come from the answer key or an SQL query, and `check_questions.php` proves them |
| Pass marks | In CLAUDE.md. They and the questions change only with the owner's approval |

**Last result:** 89 of 100, two of five pass marks missed: [haiku_final.md](../../evaluation/results/haiku_final.md). Every change of the prompts, tools or agent makes this result outdated until the test is repeated.

## All checks

| Check | What it proves | Cost | Started |
|---|---|---|---|
| Automated tests ([tests.md](../dev/tests.md)) | Import, search, tools, citations, access rights, limits and spending work. AI replies are scripted | $0 | By hand, before every pull request with code |
| PHP style and types (Pint, PHPStan) | Coding rules that a program can check: [coding.md](coding.md) | $0 | With the automated tests |
| Frontend style (ESLint, Prettier) | The same for Vue and JavaScript | $0 | By hand |
| Check of the dataset ([generator.md](../dev/generator.md#check)) | The database contains exactly the planted violations | $0 | After every change of the generator |
| Values read during import | Extracted numbers, dates and parties are right | $0 | After a change of the import |
| Search quality ([language-search.md](../features/language-search.md)) | The right document is in the top 5, per language | $0 | After a change of the search |
| Quality test | Real answers are right | Paid, or $0 with a local model | See above |

Nothing starts automatically: no check on GitHub blocks a pull request. The author runs the checks and writes the result into the pull request, and the owner reviews it.

## Protection against wrong results

- The answer key and all questions are in `evaluation/`, which the app cannot read. A test checks this.
- While the app runs, code checks every quote and record of an answer and removes what it cannot verify.
- The admin page shows every run with its steps, unchecked replies, cost and errors.
- Weak results are reported too, and questions or marks are not changed to look better.

## Not covered

- No native speaker has checked any text, and no independent person the scoring of the answers.
- The final test was not blind: its questions were known from two earlier runs.
- The five documents with hidden instructions have no test question of their own. In the final test the agent met four of them.
- The user interface has no automated tests, only a style check.
- Tried on Linux only.

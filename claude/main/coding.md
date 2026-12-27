# Coding rules

The only place for coding rules. They come from the owner and apply to all code: app, frontend, generator, tests and evaluation scripts. Other documents may link here but must not repeat a rule.

## Style

- **MUST** follow modern coding standards.
  - PHP: PER Coding Style (the successor of PSR-12), strict types in every file, typed parameters, results and constants, current PHP features.
  - Vue: the official style guide, Composition API with `<script setup>`, props with type and `required` or a default, shared logic in composables.
- **MUST** keep methods flat: at most 3 nested levels of `if`, `for`, `foreach`, `while`, `switch` or `try` in one method. Deeper levels become methods of their own.
- **NEVER** pack unreadable text into one line or constant. Long definitions get one item per line, grouped.

## Names of methods and functions

- **MUST** begin with a verb that says what happens, in PHP and JavaScript, also in tests and scripts:

  | What it does | Name begins with | Example |
  |---|---|---|
  | Returns something that exists | `get`, `find` (may find nothing), `fetch`, `read` | `getPrices`, `findSupplier` |
  | Works out or makes something and returns it | The exact verb: `calculate`, `create`, `parse`, `convert`, `format` … | `calculateCost`, `parseNumber` |
  | Stores or changes something | `save`, `set`, `add`, `insert`, `update`, `remove` … | `saveAnswer`, `setDate` |
  | Answers yes or no | `is`, `has`, `can`, or a verb such as `reads` | `isFree`, `readsDocuments` |

- **MUST** say so in the name if a method stores something and returns a value too: `answerAndSave`.
- **NEVER** use a noun alone (`history`, `price`) or a word that can be misread as storing (`recordQuestion`).
- Exception: names that a framework or library requires or that are its convention, such as `handle`, `index`, `instructions`, `maxTokens` or `useConversation`.

## Names of booleans

A boolean is a value that is only true or false. Its name must read like a statement:

- **MUST** begin the name of every boolean **database column** with `is_`, `has_`, `can_`, `in_` or a similar word, in snake case: `is_draft`, `is_uncertain`.
- **MUST** begin the name of every boolean **variable, parameter and property** with the same words, in camel case, in PHP and JavaScript: `isScan`, `hasSources`, `mayRecord`.
- **MUST** do the same for keys of arrays, settings in `app/config/` and values sent to the browser, in snake case like the columns: `is_free`, `can_forbid_tools`.
- Allowed first words: `is`, `has`, `can`, `may`, `must`, `should`, `was`, `in`.
- **NEVER** use a negative name such as `isNotFree` if a positive one exists. `isNotFound` is allowed, because "not found" is a name of its own here.
- Exception: names that a framework, library or provider prescribes, such as `http_only`, names in `.env`, and options of commands such as `--admin`.

## Lists and settings

- **MUST** use enums (`app/app/Enums/`) for fixed lists of values that the code decides on, such as statuses, types, roles and kinds.
- **NEVER** use constants or repeated text values for such lists.
- **MUST** keep everything that may change in `app/config/`: languages, scripts, AI providers, addresses (URLs), words on forms, and the structure of file formats such as XML.
- **MUST** keep each list in one place only. Other code reads it from there.
- **NEVER** hard-code such lists, addresses or codes in business logic.
- **MUST** set limits, waiting times and other numbers in `.env`, with a default value in the PHP configuration. Exception: measured values for reading documents are only in `app/config/reading.php`, because changing one needs a new import and a new check.
- **NEVER** leave magic numbers in the code. Allowed: HTTP codes, conversions of units, and numbers that belong to a fixed format such as a date.

## Languages

- **MUST** describe a language in its own file in `app/config/languages/`.
- **MUST** put code for one language, or for a group of similar languages, into a handler class in `app/app/Languages/`; a class for a single exceptional language goes into `app/app/Languages/Custom/`.
- **NEVER** write language-specific code, letters or patterns in general code such as search, import or OCR.

## Laravel

- **MUST** use Laravel's own classes for standard database operations: the schema builder in migrations, the query builder elsewhere.
- **NEVER** use raw SQL where Laravel has a method. Where it has none, a comment says why raw SQL is needed.
- **MUST** use ready-made functions of Laravel, PHP or an installed library, such as `e()`, `Str::password()` and `File`.
- **NEVER** write own code for what they already do.

## Broken results

- **NEVER** write code that repairs or partly uses a broken result, such as parsing incomplete or invalid JSON. A broken result is an error: reject it and show a clear message.
- Exception: what already existed on 2026-12-27 for answers of the AI model stays, but is not extended. This is the repair of source tags (`Citations`), the second call for a missing outcome tag (`AnswerCheck`) and showing a cut-off answer (`AskQuestion`). Reasons: [strange-solutions.md](strange-solutions.md#tags-in-the-text-instead-of-json).

## How the rules are checked

| Check | Rules |
|---|---|
| Pint (`app/pint.json`) | PHP style |
| PHPStan with Larastan (`app/phpstan.neon`) | Types, unknown methods, names of booleans in the app (`app/tests/Rules/BooleanNames.php`) |
| `CodeRulesTest` | Nested levels in PHP |
| ESLint and Prettier (`app/frontend`) | Vue and JavaScript style, nested levels, names of booleans whose value or type is written |
| `ConfigurationTest` | Every language and provider works from its entry in the configuration; the browser uses the same enum values; names of boolean columns |

Commands: [../dev/tests.md](../dev/tests.md). The other rules cannot be checked by a program and are checked by reading.

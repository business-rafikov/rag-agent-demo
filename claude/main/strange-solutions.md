# Solutions that look strange at first sight

Each of these is intentional. Read the reason before "correcting" one. Details are in the linked documents or in the named code, not here.

## Answers of the AI model

### Tags in the text instead of JSON

The model writes its answer as text and marks the outcome with `<answered/>`, `<not_found/>` or `<refused/>`, and sources with `<cite>` and `<record>`. PHP finds the tags with regular expressions (`AnswerCheck`, `AskQuestion`, `Citations`). JSON with fixed properties would look cleaner.

**Reasons** (JSON discussed and not chosen by the owner, 2026-12-27):

1. **Old and small models are supported.** Paid and free local models must be interchangeable. Small models can follow a JSON schema badly or stop using tools when one is set, and not every compatible server supports schemas. Not measured in this project. A forgotten tag can be repaired; broken JSON can lose the whole answer.
2. **A cut-off answer can still be shown.** If the output limit is reached, the text written so far stays readable and is normally marked as incomplete. Cut-off JSON is invalid, and repairing it is not permitted: [coding.md](coding.md#broken-results).

**What the tags do not decide:** code checks that every source was read in this run and contains the quote, and accepts "not found" only after a search that worked. JSON would not replace these checks, nor prevent a model from choosing the wrong outcome.

**Price of this solution:** code that repairs damaged tags, and sometimes a second AI call, see below.

### Other

| Looks strange | Reason |
|---|---|
| A second AI call may judge the answer of the first (`AnswerCheck`) | Models forget the tag or choose the wrong one. Called only if the tag is missing, or if "not found" comes with sources |
| An AI call before the real question (`ScopeCheck`) | It blocks questions that do not concern the company: [security.md](security.md#business-questions-only) |
| The answer is "streamed" only after it is complete (`ChatController`) | Sources are checked first, so the user never sees one that is removed later. The steps of the agent are shown live |
| A source with the wrong passage number can be accepted (`Citations::findPassage`) | Models sometimes name a neighbouring passage. A long enough quote decides, but only among passages read in this run |
| On the last step the tools are sent but forbidden (`StepGuard`) | The model needs the list to understand its earlier steps. Ollama cannot forbid tools, so there the list is left out |
| The rules are repeated after every question (`reminder.md`) | Models forget them in long runs |

## Money and security

| Looks strange | Reason |
|---|---|
| Every byte counts as one token before a call (`StepGuard`) | A token has at least one byte, so the estimate is never too low. The real cost replaces it afterwards |
| A call with an unknown result counts as fully paid (`Budget`) | The provider may have charged it: [security.md](security.md#limits) |
| The AI model writes its own SQL | Questions about all records need it. The protection is a database account that can only read chosen views: [security.md](security.md#access) |
| A finding needs a button; asking for it in the chat does not work | Text in a question or document must not make the agent record something: [security.md](security.md#hostile-input) |
| The import starts a new process for every file (`Import`) | A damaged file can crash or block only its own process, which gets no keys |

## Search and database

| Looks strange | Reason |
|---|---|
| A vector database without a vector index | The index missed right documents; comparing all passages takes 17 ms: [001](../decisions/001-database.md) |
| Vectors are sent with raw SQL (`Search::findByMeaning`) | Laravel's method sends them as text, which MariaDB reads again for every passage |
| Three kinds of keyword search, in two table engines | No single one works for all 8 languages: [004](../decisions/004-language-search.md) |
| The Mroonga table is filled after the transaction, not in it | Mroonga cannot roll back: [language-search.md](../features/language-search.md#asian-spaceless-languages-chinese-khmer-mroonga) |
| Amharic words are stored as hexadecimal codes, once whole and once without vowels | Words change form, and MariaDB must treat each piece as one word: [language-search.md](../features/language-search.md#amharic-our-preparation) |
| `docker/app/preload.php` loads the files of one library when PHP starts | The library calls Snowball through FFI. FFI is blocked in web requests for security, except for files loaded this way |
| English and French words are stored with two stems | Both use the Latin script, and the language of a single word is not known |

## Reading of documents

| Looks strange | Reason |
|---|---|
| A scan is read up to three times (`Ocr::recognise`) | First to find the script, then with the right models, then in English, whose clearly read codes and numbers replace the others |
| Values that look wrong are stored unchanged (`FieldReader`) | Errors in the documents are what the auditor looks for. Doubtful readings are only marked as uncertain |
| Names of suppliers, products and labels are compared by letters (`Text::calculateSimilarity`), although embeddings are available | [Comparison of names](#comparison-of-names-by-letters) |
| Every language has a list of words printed on forms (`forms` in `app/config/languages/`), although an AI model could read the forms | [Word lists for forms](#word-lists-for-forms) |
| Thresholds are in `reading.php`, not in `.env` | They were measured, and a change needs a new import and check: [coding.md](coding.md) |

### Word lists for forms

The import knows that "Total à payer" and "المبلغ المستحق" both mean the total, because these words are in the lists. No AI model reads the forms.

- **No cost:** reading a document costs nothing, also when all documents are imported again.
- **Always the same result:** the same file gives the same values, so a change can be tested.
- **No invented numbers:** a value is either read from the page or missing.

Weak point: the lists were written for the forms of our invented dataset. A value beside an unknown word is not stored until the word is added; the document can still be found by search. For a company with many unknown forms, an AI model could read only those where the lists find nothing, and its values would be marked as uncertain. This is not built.

### Comparison of names by letters

The import must know whether two names are the same, only written differently. Embeddings answer another question: whether two texts are about the same topic.

| Compared | Letters | Embeddings (BGE-M3) |
|---|---|---|
| Stalmeria, Stalmerya (typing error) | 0.89 | 0.81 |
| Orvelle Cement, Soriyapich Cement Co. (two companies) | 0.44 | 0.59 |
| passport, identity document (related words) | 0.13 | 0.64 |

- **Clearer limit:** letters separate "same" and "different" better. This is a small test with a few pairs, not proof.
- **Related is not the same:** embeddings could connect an invoice with a similar product instead of the right one.
- **Can be checked:** "one of nine letters differs" is a reason that an auditor understands.
- **Simple:** no model is needed for each name.

Names are only the second choice, after the tax number and the order number. Weak points: a product name in completely different words is not recognised, and names that differ only in a number look alike.

## Docker and repository

| Looks strange | Reason |
|---|---|
| A Python package is downloaded, although there is no Python | It is only the carrier of the finished PDFium library: [005](../decisions/005-php-only.md) |
| Ollama runs in an image of our own | The official image contains large graphics card libraries that are not needed |
| Computed embeddings are in the repository | A new installation loads them instead of computing them again: [ai.md](ai.md#embeddings) |

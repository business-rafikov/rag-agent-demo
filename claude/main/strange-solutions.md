# Solutions that look strange at first sight

Each of these is intentional. Read the reason before "correcting" one.

**In detail:** [Tags instead of JSON](#tags-in-the-text-instead-of-json) · [Last step of the agent](#last-step-of-the-agent) · [Word lists for forms](#word-lists-for-forms) · [Comparison of names by letters](#comparison-of-names-by-letters) · [C libraries called from PHP (FFI)](#c-libraries-called-from-php-ffi)

**In short:** [Answers of the AI model](#answers-of-the-ai-model) · [Money and security](#money-and-security) · [Search and database](#search-and-database) · [Reading of documents](#reading-of-documents) · [Docker and repository](#docker-and-repository)

# In detail

## Tags in the text instead of JSON

**Looks strange:** the model writes its answer as text and marks the outcome with `<answered/>`, `<not_found/>` or `<refused/>`, and sources with `<cite>` and `<record>`. JSON with fixed properties would look cleaner. It was discussed and not chosen by the owner on 2026-12-27.

**How it works:** PHP finds the tags with regular expressions (`AnswerCheck`, `AskQuestion`, `Citations`). The tags alone decide nothing: code checks that every source was read in this run and contains the quote, and accepts "not found" only after a search that worked. JSON would not replace these checks, nor prevent a model from choosing the wrong outcome.

**Reasons:**

- **Old and small models are supported.** Paid and free local models must be interchangeable. Small models can follow a JSON schema badly or stop using tools when one is set, and not every compatible server supports schemas. A forgotten tag can be repaired; broken JSON can lose the whole answer.
- **A cut-off answer can still be shown.** If the output limit is reached, the text written so far stays readable and is normally marked as incomplete. Cut-off JSON is invalid, and repairing it is not permitted: [coding.md](coding.md#broken-results).

**Weak points:** code that repairs damaged tags is needed, and sometimes a second AI call. How well small models follow a JSON schema was not measured in this project.

## Last step of the agent

**Looks strange:** on the last step the tools are sent to the model, but forbidden (`StepGuard`).

**How it works:** the agent works in steps: the model asks for a tool, our program runs it, and the model sees the result. A step is the last one if

- the largest number of steps is reached (`AI_MAX_STEPS`), or
- the money for this question might not be enough for one more step after this one. Free models have only the first limit.

Now the model must answer, because no step is left in which it could use the result of another tool. The call gets two additions:

- **A message:** "This is the last step. Do not call a tool. Answer now with the evidence you have…"
- **A setting, `tool_choice: none`:** the model sees the tools, but the provider does not let it use them.

**Reasons:**

- **Why a setting, not only the message:** a message is a request, which a model can ignore.
- **Why the list of tools is still sent:** the conversation contains the earlier tool calls and their results, as in the table. Without the list, the model would see these calls, but no description of what the tools do and what their results mean.

| Step | Content |
|---|---|
| 1 | Model: `search_documents` with "cement price". Result: passages |
| 2 | Model: `calculate` with "120 * 7.5". Result: 900 |
| 3, the last | Model: writes the answer |

**Weak point:** Ollama has no such setting. With the list, a local model could still ask for a tool, and the question would end without an answer. So the list is left out there; the earlier calls and results stay in the conversation, and the message is sent too. How much worse answers become without the list was not measured. `can_forbid_tools` in `app/config/providers.php` says which way a provider gets.

## Word lists for forms

**Looks strange:** every language has a list of words printed on forms (`forms` in `app/config/languages/`), although an AI model could read the forms.

**How it works:** the import knows that "Total à payer" and "المبلغ المستحق" both mean the total, because these words are in the lists. No AI model reads the forms.

**Reasons:**

- **No cost:** reading a document costs nothing, also when all documents are imported again.
- **Always the same result:** the same file gives the same values, so a change can be tested.
- **No invented numbers:** a value is either read from the page or missing.

**Weak point:** the lists were written for the forms of our invented dataset. A value beside an unknown word is not stored until the word is added; the document can still be found by search. For a company with many unknown forms, an AI model could read only those where the lists find nothing, and its values would be marked as uncertain. This is not built.

## Comparison of names by letters

**Looks strange:** names of suppliers, products and labels are compared by letters (`Text::calculateSimilarity`), although embeddings are available.

**How it works:** the import must know whether two names are the same, only written differently. Embeddings answer another question: whether two texts are about the same topic. Names are only the second choice, after the tax number and the order number.

| Compared | Letters | Embeddings (BGE-M3) |
|---|---|---|
| Stalmeria, Stalmerya (typing error) | 0.89 | 0.81 |
| Orvelle Cement, Soriyapich Cement Co. (two companies) | 0.44 | 0.59 |
| passport, identity document (related words) | 0.13 | 0.64 |

**Reasons:**

- **Clearer limit:** letters separate "same" and "different" better. This is a small test with a few pairs, not proof.
- **Related is not the same:** embeddings could connect an invoice with a similar product instead of the right one.
- **Can be checked:** "one of nine letters differs" is a reason that an auditor understands.
- **Simple:** no model is needed for each name.

**Weak points:** a product name in completely different words is not recognised, and names that differ only in a number look alike.

## C libraries called from PHP (FFI)

**Looks strange:** PHP code contains declarations in the language C (`Pdfium::HEADER`), and `docker/app/preload.php` loads the files of one library when PHP starts.

**How it works:** FFI (Foreign Function Interface) is a part of PHP that calls libraries written in C. PHP gets the path of the library and the declarations of its functions, for example `int FPDF_GetPageCount(void* document);`. Then it calls them almost like its own functions.

| Library | Task | Called by | Runs |
|---|---|---|---|
| PDFium | Text of PDF files with its position; pages as images for OCR | `Pdfium`, our code | Only in the import |
| Snowball | Removes the endings of words for keyword search | The package `amaccis/php-stemmer` | In the import, and in web requests for the words of a question |

**Reasons:**

- **The good libraries exist only in C.** Why PDFium: [005](../decisions/005-php-only.md).
- **Less to maintain:** the other ways are a PHP extension of our own that must be compiled, or the same logic written again in PHP.
- **No other program or language:** PHP does not have to start a separate program for each PDF page or each word.

**Weak point:** C has no safety net. A wrong call or a damaged file can crash the whole process, and somebody who could run their own PHP code here could use FFI to go around the limits of PHP. Therefore:

- **Web requests:** FFI is blocked (`ffi.enable = preload` in `docker/app/php.ini`). Only the files in `preload.php` may use it, which are those of the Snowball package. They are loaded once, when PHP starts.
- **PDF files:** they cannot be trusted. Each one is read in a process of its own, with a time limit and without the application key and the AI key. A damaged file stops only its own process.
- **Changes:** the declarations must fit the version of the library exactly, because PHP cannot check them. After an update of PDFium, compare them and run the tests.

# In short

## Answers of the AI model

| Looks strange | Reason |
|---|---|
| A second AI call may judge the answer of the first (`AnswerCheck`) | Models forget the tag or choose the wrong one. Called only if the tag is missing, or if "not found" comes with sources |
| An AI call before the real question (`ScopeCheck`) | It blocks questions that do not concern the company: [security.md](security.md#business-questions-only) |
| The answer is "streamed" only after it is complete (`ChatController`) | Sources are checked first, so the user never sees one that is removed later. The steps of the agent are shown live |
| A source with the wrong passage number can be accepted (`Citations::findPassage`) | Models sometimes name a neighbouring passage. A long enough quote decides, but only among passages read in this run |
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
| English and French words are stored with two stems | Both use the Latin script, and the language of a single word is not known |

## Reading of documents

| Looks strange | Reason |
|---|---|
| A scan is read up to three times (`Ocr::recognise`) | First to find the script, then with the right models, then in English, whose clearly read codes and numbers replace the others |
| Values that look wrong are stored unchanged (`FieldReader`) | Errors in the documents are what the auditor looks for. Doubtful readings are only marked as uncertain |
| Thresholds are in `reading.php`, not in `.env` | They were measured, and a change needs a new import and check: [coding.md](coding.md) |

## Docker and repository

| Looks strange | Reason |
|---|---|
| A Python package is downloaded, although there is no Python | It is only the carrier of the finished PDFium library: [005](../decisions/005-php-only.md) |
| Ollama runs in an image of our own | The official image contains large graphics card libraries that are not needed |
| Computed embeddings are in the repository | A new installation loads them instead of computing them again: [ai.md](ai.md#embeddings) |

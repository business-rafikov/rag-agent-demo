# Keyword search by language

Status: built and measured on the sample, see "Results". Decision and test results: [../decisions/004-language-search.md](../decisions/004-language-search.md).

| Text | Class | Index | Table engine |
|---|---|---|---|
| Asian spaceless: Chinese, Khmer | `Keywords/SpacelessPieces` | Mroonga, tokenizer `TokenBigramSplitSymbolAlphaDigit` | Mroonga |
| Amharic | `Custom/Amharic` | Our prepared columns, FULLTEXT | InnoDB |
| Russian | `Custom/Russian` | Our prepared column, FULLTEXT | InnoDB |
| All others | `Keywords/SpacedWords` | Plain FULLTEXT | InnoDB |

The classes are in `app/app/Languages/`.

A passage goes into every index whose script it contains, so mixed documents need no language detection. The original text is never changed; citations are checked against it.

## Asian spaceless languages (Chinese, Khmer): Mroonga

- The text is copied unchanged into the table `search_asian_spaceless` with its passage ID. "Asian spaceless" means Asian languages written without spaces between words. Others, such as Japanese, Thai, Lao or Burmese, could use the same table after a test. Queries are sent as phrases, so characters must be adjacent.
- Mroonga does not roll back. Therefore the import commits the InnoDB data first and writes the Mroonga row afterwards. Searches join to the passages table, so leftover rows never appear.
- After each import both tables are compared, and missing or outdated rows are replaced.
- A question in Chinese or Khmer is cut into short overlapping pieces, because its words are unknown. Passages with more and rarer pieces come first.
- Known limit: 和服 (kimono) is also found inside 产品**和服**务 (products and services).

## Amharic: our preparation

The same function runs on import and on the search words:

1. Normalise Unicode and remove invisible characters.
2. Unify letters that sound the same: ሠ=ሰ, ሐ=ኀ=ሀ, ዐ=አ, ፀ=ጸ.
3. `amharic_exact`: whole words. ሥልጠና and ስልጠና become equal.
4. `amharic_loose`: vowels removed, then pairs of consonants. ደረሰኝ (invoice) and የደረሰኙ (of the invoice) share ደረ, ረሰ, ሰኘ.
5. Each piece is written as a hexadecimal code, so MariaDB treats it as one plain word.

Exact matches always rank above loose ones, because loose matching also finds unrelated words with the same consonants. A version number of the rules is stored; a change rebuilds only these columns, without AI cost.

## Russian: our preparation

Russian words change their endings: цена, цены, цену, цен. The same function runs on import and on the search words: ё becomes е, and the longest known ending of a noun or adjective is removed, but at least three letters stay. All forms above become "цен" in the column `russian_stems`.

- Before, words under 6 letters were searched exactly, so "цена" did not find "цены".
- Counted on the Russian e-mails and Word files of the full dataset, compared with the Snowball stemmer: 89% of other word forms are found, before 35%. Of the words found, 1% are other words, before 11%.
- Known limits: verb forms such as "заплатил" and "заплатить" stay different, because verb endings would damage nouns such as "материал". Words whose stem changes are not found either: "день" and "дни".

## Combined result

Results of all indexes and of vector search are merged by rank. Codes have weight 3, meaning and each keyword list 1.

## Results (2026-12-25, "Meaning and keywords" and "Keywords only" repeated on 2026-12-27)

32 development questions, 4 per language, written by the AI and not checked by native speakers. Counted: is a right document among the first 5?

| Full dataset, 3,063 files | Right document first | In the top 5 | Time per question |
|---|---|---|---|
| **Meaning and keywords (used)** | 20 of 32 | **29 of 32** | about 0.1 s |
| The same, meaning counts twice (as before) | 24 of 32 | 27 of 32 | about 0.1 s |
| Meaning only | 24 of 32 | 27 of 32 | about 0.1 s |
| Keywords only | 18 of 32 | 23 of 32 | 3 ms |
| Before: with the vector index, meaning counts twice | 21 of 32 | 23 of 32 | 62 ms |

- With the sample of 103 files the earlier settings found 32 of 32. More files make search harder.
- The vector index lost right documents, so all passages are compared now: [../decisions/001-database.md](../decisions/001-database.md).
- The settings were chosen with these same 32 questions, so the result is slightly too good. The 100 final test questions were not used.
- Not found: a Chinese question about a price in an English contract, a Khmer question about the deposit for a flat (rental invoices for scaffolding came first), and an Amharic question for invoices of guard services (e-mails about them came first).
- Six single words each in Chinese, Khmer and Amharic: all passages with the word were found, or the first 30, and always ranked before others.

- Effect of the Russian preparation: keywords alone find 3 instead of 2 of the 4 Russian questions. Together with search by meaning nothing changed, because that already found all 4.
- Russian words in the full dataset, before and after: "цена" 162 and 173 passages, "счёт" 282 and 314. "договор" 49 and 29: the 20 others were words such as "договорились" (agreed). All 29 are now among the first 30, before 27.

MariaDB settings: `innodb_ft_min_token_size=1`, stopwords off, Mroonga plugin loaded at start.

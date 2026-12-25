# Keyword search by language

Status: built and measured on the sample, see "Results". Decision and test results: [../decisions/004-language-search.md](../decisions/004-language-search.md).

| Text | Class | Index | Table engine |
|---|---|---|---|
| Asian spaceless: Chinese, Khmer | `Keywords/SpacelessPieces` | Mroonga, tokenizer `TokenBigramSplitSymbolAlphaDigit` | Mroonga |
| Amharic | `Custom/Amharic` | Our prepared columns, FULLTEXT | InnoDB |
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

## Combined result

Results of all indexes and of vector search are merged by rank. Meaning has weight 2, codes 3, each keyword list 1.

## Results (sample, 103 files, 2026-12-25)

32 development questions, 4 per language, written by the AI and not checked by native speakers. Counted: is a right document among the first 5?

| Method | Right document first | In the top 5 | Time per question |
|---|---|---|---|
| Meaning and keywords (used) | 25 of 32 | **32 of 32** | 63 ms |
| Meaning only | 26 of 32 | 32 of 32 | 60 ms |
| Keywords only | 21 of 32 | 26 of 32 | 3 ms |

- Keywords only: English and Arabic 4 of 4, the other languages 3 of 4 each. The missed questions are in one language and the document in another, which keywords cannot connect.
- Six single words each in Chinese, Khmer and Amharic: every passage that contains the word was found, and ranked before all others.
- Keywords did not improve this small test. They are kept for exact numbers and names, and for the case that the embedding model is not available.
- **100 files are an easy test.** With 3,000 files many more documents are similar, so stage 8 must measure again.

MariaDB settings: `innodb_ft_min_token_size=1`, stopwords off, Mroonga plugin loaded at start.

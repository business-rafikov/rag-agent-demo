# Keyword search by language

Status: design, not built. Decision and test results: [../decisions/004-language-search.md](../decisions/004-language-search.md).

| Text | Index | Table engine |
|---|---|---|
| Asian spaceless: Chinese, Khmer | Mroonga, tokenizer `TokenBigramSplitSymbolAlphaDigit` | Mroonga |
| Amharic | Our prepared columns, FULLTEXT | InnoDB |
| All others | Plain FULLTEXT | InnoDB |

A passage goes into every index whose script it contains, so mixed documents need no language detection. The original text is never changed; citations are checked against it.

## Asian spaceless languages (Chinese, Khmer): Mroonga

- The text is copied unchanged into the table `search_asian_spaceless` with its passage ID. "Asian spaceless" means Asian languages written without spaces between words. Others, such as Japanese, Thai, Lao or Burmese, could use the same table after a test. Queries are sent as phrases, so characters must be adjacent.
- Mroonga does not roll back. Therefore the import commits the InnoDB data first and writes the Mroonga row afterwards. Searches join to the passages table, so leftover rows never appear.
- A check after each import compares both tables; a command rebuilds the Mroonga table from the passages.
- Known limit: 和服 (kimono) is also found inside 产品**和服**务 (products and services).

## Amharic: our preparation

The same function runs on import and on the search words:

1. Normalise Unicode and remove invisible characters.
2. Unify letters that sound the same: ሠ=ሰ, ሐ=ኀ=ሀ, ዐ=አ, ፀ=ጸ.
3. `search_exact`: whole words. ሥልጠና and ስልጠና become equal.
4. `search_loose`: vowels removed, then pairs of consonants. ደረሰኝ (invoice) and የደረሰኙ (of the invoice) share ደረ, ረሰ, ሰኘ.
5. Each piece is written as a hexadecimal code, so MariaDB treats it as one plain word.

Exact matches always rank above loose ones, because loose matching also finds unrelated words with the same consonants. A version number of the rules is stored; a change rebuilds only these columns, without AI cost.

## Combined result

Results of all indexes and of vector search are merged by rank. Ranking and merging are designed but not tested; stage 4 measures them.

MariaDB settings: `innodb_ft_min_token_size=1`, stopwords off, Mroonga plugin loaded at start.

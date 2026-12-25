# Keyword search preparation for Chinese, Khmer and Amharic

Status: tested as a prototype, not yet built. Test results: [../decisions/004-language-search.md](../decisions/004-language-search.md).

## Idea

MariaDB's keyword index expects words separated by spaces. Our code turns each passage into a line of search codes separated by spaces and stores it in an extra column. The question goes through the same function, so equal text always gives equal codes. The original text is never changed: it is what users see and what citations are checked against.

## Steps

1. Normalise Unicode (NFC) and remove invisible characters such as zero-width spaces.
2. Split the text into runs of one script. A mixed document is handled run by run, so no language detection is needed.
3. Apply the rule for that script (below).
4. Write each piece as a hexadecimal code, e.g. 合同 becomes `g5408540c`. MariaDB then treats it as one plain word and can't break it at Khmer signs.
5. Store the codes in indexed columns beside the text: `search_exact` and `search_loose`.

| Script | Rule | Example |
|---|---|---|
| Chinese | Each character, and each neighbouring pair | 合同价格 gives 合同, 同价, 价格 |
| Khmer | The same with character clusters (a letter with its signs) | កិច្ចសន្យា gives កិច្ច, ច្ចស, សន្យា |
| Amharic, exact | Whole word, spelling variants unified (ሠ=ሰ, ሐ=ኀ=ሀ, ዐ=አ, ፀ=ጸ) | ሥልጠና and ስልጠና become equal |
| Amharic, loose | Vowels removed, then pairs of consonants | ደረሰኝ and የደረሰኙ share ደረ, ረሰ, ሰኘ |
| Others | Words as they are | |

Single characters are used only when the search word is one character long.

## Query

1. The agent passes keywords. Each keyword becomes codes that must all be present; several keywords are ranked by how many match.
2. MariaDB returns candidates from both columns. Exact matches rank above loose ones.
3. For Chinese and Khmer, code confirms that the keyword really occurs in the original text, which removes passages where the pairs are merely scattered.
4. The result is merged with vector search, which finds synonyms and other languages.

## Limits

- 和服 (kimono) is found inside 产品**和服**务 (products and services), because the characters really are adjacent. Rare; ranking and the agent's reading handle it.
- Amharic vowel removal confuses unrelated words with the same consonants, so loose matches never outrank exact ones.
- Synonyms and cross-language questions are not covered here; that is the job of vector search.
- Steps 1 and 3 of the query, and the ranking, are designed but not tested yet. Stage 4 measures them.

## Settings and changes

- MariaDB: `innodb_ft_min_token_size=1`, stopwords off.
- A version number of the rules is stored with each passage. When the rules change, only these columns are rebuilt, without AI cost.

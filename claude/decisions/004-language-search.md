# 004: Keyword search in Chinese, Khmer and Amharic

**Recommendation: MariaDB with our own text preparation in Laravel.** No tested product handles all three languages by itself, so changing the database does not remove the need for this code. Decision: pending owner approval.

This is about keyword search only. Vector search does not depend on the database's language support; it depends on the embedding model.

## Test (2026-12-25)

24 short sentences and 30 queries, written by the AI and not checked by native speakers. Cells show correct matches found / expected. "+n" is the number of wrong matches.

| Solution | Chinese | Khmer | Amharic |
|---|---|---|---|
| MariaDB 12.3 built-in | 0/13 | 0/15 | 6/15 |
| **MariaDB + own preparation** | **13/13 +1** | **15/15** | **15/15** |
| MariaDB + PHP dictionary (ICU) | 13/13 | 13/15 | 6/15 |
| MariaDB 11.8 + Mroonga, best setting | 13/13 +1 | 15/15 | 10/15 |
| MySQL 9.7 ngram | 13/13 +1 | 15/15 | 10/15 |
| PostgreSQL + PGroonga, default | 13/13 +1 | 9/15 | 7/15 |
| PostgreSQL + pg_search, ICU | 13/13 +1 | 11/15 | 6/15 |
| PostgreSQL + pg_search, jieba | 13/13 | 15/15 +11 | 11/15 +3 |
| Meilisearch 1.60 | 13/13 | 12/15 | 6/15 |
| Manticore, best setting | 13/13 | 4/15 | 6/15 |
| Qdrant 1.21 multilingual | 13/13 | 0/15 | 6/15 |
| OpenSearch 3.10 without ICU plugin | 13/13 +1 | 0/15 | 6/15 |

The test is small: it separates "works" from "does not work", not good from very good. Other settings might improve some products.

## Reviewed but not tested

| Option | Why |
|---|---|
| OpenSearch or Elasticsearch with ICU plugin | Plugin not downloadable here. Its documentation describes a Chinese dictionary and Khmer syllable rules. Heavy for this demo |
| Milvus, Weaviate, Typesense, Vespa | A second system to run beside the SQL database. No Khmer or Amharic support confirmed in their documentation |
| TiDB | Multilingual text search documented only for its cloud service |
| Percona Server for MySQL | Vector index is only a technical preview |
| BGE-M3 sparse vectors instead of keyword search | Possible later; depends on the embedding choice |

## How our preparation works

- **Chinese and Khmer:** index every character (Khmer: character cluster) and every neighbouring pair.
- **Amharic:** index whole words, and additionally pairs of consonants with vowels and spelling variants removed. Word endings change the last letter (ደረሰኝ, ደረሰኙ), which defeats ordinary search. Whole-word matches rank above consonant matches.
- About 100 lines of PHP, run on import and on each query, with its own tests. It works the same on PostgreSQL.

## Check on independent text (Universal Declaration of Human Rights, 300 words per language)

| Language | Result |
|---|---|
| Chinese | 634 of 634 found, no wrong matches |
| Khmer | All 1,008 occurrences of longer words found. All 202 occurrences of one-cluster words missed with pairs only; found once single clusters were indexed too |
| Amharic | All 518 found, against 458 (88%) by the plain method. But 47% of returned passages were extra: some real word forms, some unrelated |

**Weak point:** the Amharic consonant method finds much but is imprecise. That is acceptable only because exact matches rank first and vector search is combined with it. Stage 4 measures it on the sample.

## Choices

| | Solution | For | Against |
|---|---|---|---|
| **A** | **MariaDB + own preparation** | One database, your original stack, best language result | Filter workaround from 001 |
| B | PostgreSQL + pgvector + the same preparation | Stronger vector search with filters | Leaves the original stack, no language advantage |
| C | MariaDB + Meilisearch | Ready-made dictionary for Chinese | Second system to keep in sync, Khmer weaker, Amharic still needs our code |

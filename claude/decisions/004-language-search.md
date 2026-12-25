# 004: Keyword search in Chinese, Khmer and Amharic

**Decision by the owner, 2026-12-25: Mroonga for Chinese and Khmer, our own preparation for Amharic.** The recommendation had been our own preparation for all three.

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

How it will work: [../features/language-search.md](../features/language-search.md).

## Check on independent text (Universal Declaration of Human Rights, 300 words per language)

| Language | Result |
|---|---|
| Chinese | 634 of 634 found, no wrong matches |
| Khmer | All 1,008 occurrences of longer words found. All 202 occurrences of one-cluster words missed with pairs only; found once single clusters were indexed too |
| Amharic | All 518 found, against 458 (88%) by the plain method. But 47% of returned passages were extra: some real word forms, some unrelated |

**Weak point:** the Amharic consonant method finds much but is imprecise. That is acceptable only because exact matches rank first and vector search is combined with it. Stage 4 measures it on the sample.

## Mroonga on MariaDB 12.3.4 (checked 2026-12-25)

| Check | Result |
|---|---|
| Installation | Package `mariadb-plugin-mroonga` from MariaDB's own repository. The official Docker image lacks it, so we build our own image |
| Independent text, 300 words per language | Chinese 979 of 979, Khmer 1,201 of 1,201 found. In Khmer, 191 further matches cut through a character cluster; accepted |
| Required setting | Tokenizer `TokenBigramSplitSymbolAlphaDigit`. The default misses Khmer words |
| Rollback | **Not supported:** the row stayed after a rollback |
| Forced stop of the server | Data and index intact in one test |
| Age | Bundled Mroonga 7.07 is an old release |
| Processors | Tested on x86-64 only. MariaDB documents only x86-64, though Debian also ships ARM packages |

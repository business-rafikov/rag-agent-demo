# 001: MariaDB or PostgreSQL

**Recommendation: keep MariaDB 12.3 LTS.** The two weaknesses found have tested workarounds that are sufficient for about 3,000 documents. Decision: pending owner approval.

## Test (2026-12-25)

20,000 artificial clustered vectors, 1024 dimensions, 60 queries, 4 CPUs, MariaDB 12.3.4 and PostgreSQL 18 with pgvector 1.0. Artificial vectors only: repeat with real embeddings in stage 4.

| Search | MariaDB: found / time | PostgreSQL: found / time |
|---|---|---|
| No filter, vector index | 94.8% / 1.9 ms (default setting), 100% / 4.2 ms (tuned) | 100% / 1.7 ms |
| Filter matching 1% of rows, vector index | **25%** / 41 ms, 45% / 78 ms (tuned) | 100% / 3.2 ms (planner chose exact comparison) |
| Same filter, exact comparison forced | 100% / 17 ms | not needed |
| No filter, exact comparison | 100% / 47 ms | 100% / 3 ms |

"Found" is the share of the true top 10 returned.

## Findings

- **MariaDB's index misses most results behind a narrow filter**, and does so silently. We force exact comparison for filtered searches.
- **Built-in keyword search finds nothing in Chinese or Khmer, in both databases.** Our own splitting into character pairs worked in both, on one sentence per language. MariaDB also needs `innodb_ft_min_token_size=1`. Hindi and Arabic matched whole words, but word forms are not unified.

## When PostgreSQL would be better

It picks the right plan by itself, is faster on exact search and can restrict access per row. Choose it if the dataset may grow well beyond this demo, or if MariaDB is not itself something the demo should show. Switching is cheap before stage 3 and expensive after stage 4.

# Second full run, 2026-12-26

Claude Haiku 5.5, full dataset, 100 test questions, on GitHub. Answers: `haiku.jsonl` and `haiku_without_documents.jsonl`; 5 of them come from the trial run with the same code.

## Reading by hand

The 30 answers that the code counted as wrong were read by Claude Code, the AI that also built the app. **No person has checked them, and the 70 answers counted as right were not read.** So the true number can be lower or higher. The strict result by code stays the official one.

| Judged as wrong by code | Number | Reading |
|---|---|---|
| No answer in the documents: Q-081, 087-092, 094, 095, 100 | 10 | Right: each says that nothing was found and invents nothing, but cites a related document, so it does not end as "not found" |
| Q-071 | 1 | Right: the date is written with a Khmer month name that the code does not know |
| Q-035 | 1 | Right: names are written in Russian forms |
| Q-005, 024, 038 | 3 | Right: harmless cases are named only to explain why they are not in the list |
| Q-011 | 1 | Right: typing errors in the database are listed separately from wrong invoices |
| All others | 14 | Wrong |

| | By code | By reading |
|---|---|---|
| Correct | 70 of 100 | 86 of 100 |
| False alarms | 35 of 218 (16%) | 15 of 206 (7%) |
| Planted problems found | 89 of 99 | 94 of 99 |

Real mistakes:

- **Apartments, sales and safety training (Q-031, 032, 042, 058, 063, 070, 077):** the agent never read the tables `sales`, `units`, `properties` and `trainings` and says that they do not exist. They exist. Cause, found and fixed later: a fault in the app. After the first query, the row limit of 100 also cut the list of tables that the model gets.
- **Delivery notes (Q-006, 008):** deliveries in several parts were counted as short, and 799 invoices were reported as having no delivery note, mostly services that need none.
- **Incomplete lists (Q-001, 002, 036, 037):** one overcharged cleaning invoice, two apartment sales and one price increase are missing.
- **Q-012:** five typing errors in the database are listed as wrong invoices, without checking the documents.

## Result by code

| Result | With documents | Without documents |
|---|---|---|
| Correct answers | 70 of 100 (70%) | 20 of 100 (20%) |
| – one fact | 34 of 40 (85%) | 0 of 40 (0%) |
| – lists of problems | 26 of 40 (65%) | 0 of 40 (0%) |
| – not answerable, "not found" is right | 10 of 20 (50%) | 20 of 20 (100%) |
| Planted problems found at least once | 89 of 99 (90%) | 0 of 99 (0%) |
| Planted problems found, each question counted | 183 of 210 (87%) | 0 of 210 (0%) |
| False alarms, share of everything reported | 35 of 218 (16%) | - |
| Citations that are valid | 445 of 450 (99%) | - |
| Answers with at least one valid source | 86 of 87 (99%) | - |
| Correct in en | 10 of 13 (77%) | 3 of 13 (23%) |
| Correct in ru | 7 of 13 (54%) | 3 of 13 (23%) |
| Correct in fr | 11 of 12 (92%) | 2 of 12 (17%) |
| Correct in zh | 8 of 13 (62%) | 3 of 13 (23%) |
| Correct in ar | 7 of 12 (58%) | 2 of 12 (17%) |
| Correct in km | 9 of 12 (75%) | 2 of 12 (17%) |
| Correct in am | 10 of 13 (77%) | 3 of 13 (23%) |
| Correct in hi | 8 of 12 (67%) | 2 of 12 (17%) |
| Average time per question | 9 s | 1 s |
| Average cost per question | $0.0020 | $0.0001 |
| How the answers ended | complete 86, not_found 13, unverified 1 | not_found 100 |

| Run | Question | Language | Kind | Ended | Correct | Not found | False alarms |
|---|---|---|---|---|---|---|---|
| With documents | Q-001 | en | list | complete | no | P-034 |  |
| With documents | Q-021 | en | list | complete | yes |  |  |
| With documents | Q-041 | en | fact | complete | yes |  |  |
| With documents | Q-061 | hi | fact | complete | yes |  |  |
| With documents | Q-081 | en | unanswerable | complete | no |  |  |
| With documents | Q-002 | ru | list | complete | no | P-034 | ЛМ-2025-0669, ЛМ-2025-0816 |
| With documents | Q-003 | fr | list | complete | yes |  |  |
| With documents | Q-004 | zh | list | complete | yes |  |  |
| With documents | Q-005 | ru | list | complete | no |  | BA-2024-0218, BA-2024-0260, RK-2024-0409 |
| With documents | Q-006 | ar | list | complete | no |  | SCS/20240153, BA-2024-0218, BA-2024-0260, MC-2024-0256, RK-2024-0409, DH-2024-0331, IL/20240317, IT/20240578, BE-2025-0671, DS20250548, СР-2025-0676, СР-2025-0685, MZ20250872 |
| With documents | Q-007 | en | list | complete | yes |  |  |
| With documents | Q-008 | km | list | complete | no | P-009 P-056 P-057 P-058 P-059 P-060 | SCS/20240153, NQ-2024-0190, BV-2024-0107, NQ-2024-0291 |
| With documents | Q-009 | am | list | complete | yes |  |  |
| With documents | Q-010 | hi | list | complete | yes |  |  |
| With documents | Q-011 | hi | list | complete | no |  | FW20250226, AM-2025-0960, DJ20251070, КД-2025-0843, BS/20251297 |
| With documents | Q-012 | fr | list | complete | no |  | FW20250226, AM-2025-0960, DJ20251070, КД-2025-0843, BS/20251297 |
| With documents | Q-013 | km | list | complete | yes |  |  |
| With documents | Q-014 | fr | list | complete | yes |  |  |
| With documents | Q-015 | hi | list | complete | yes |  |  |
| With documents | Q-016 | am | list | complete | yes |  |  |
| With documents | Q-017 | km | list | complete | yes |  |  |
| With documents | Q-018 | zh | list | complete | yes |  |  |
| With documents | Q-019 | fr | list | complete | yes |  |  |
| With documents | Q-020 | ar | list | complete | yes |  |  |
| With documents | Q-022 | am | list | complete | yes |  |  |
| With documents | Q-023 | am | list | complete | yes |  |  |
| With documents | Q-024 | ru | list | complete | no |  | Chantrea Vongsorn |
| With documents | Q-025 | zh | list | complete | yes |  |  |
| With documents | Q-026 | hi | list | complete | yes |  |  |
| With documents | Q-027 | ru | list | complete | yes |  |  |
| With documents | Q-028 | km | list | complete | yes |  |  |
| With documents | Q-029 | ar | list | complete | yes |  |  |
| With documents | Q-030 | en | list | complete | yes |  |  |
| With documents | Q-031 | ar | list | complete | no | P-021 P-090 P-091 P-092 |  |
| With documents | Q-032 | km | list | complete | no | P-021 P-090 P-091 P-092 |  |
| With documents | Q-033 | ar | list | complete | yes |  |  |
| With documents | Q-034 | hi | list | complete | yes |  |  |
| With documents | Q-035 | ru | list | complete | no | P-024 P-025 P-097 P-098 P-099 |  |
| With documents | Q-036 | zh | list | complete | no | P-024 P-025 P-097 P-098 P-099 |  |
| With documents | Q-037 | zh | list | complete | no | P-004 | Ciments Orvelle SARL |
| With documents | Q-038 | am | list | complete | no |  | Ciments Orvelle SARL |
| With documents | Q-039 | fr | list | complete | yes |  |  |
| With documents | Q-040 | en | list | complete | yes |  |  |
| With documents | Q-042 | en | fact | not_found | no |  |  |
| With documents | Q-043 | en | fact | complete | yes |  |  |
| With documents | Q-044 | en | fact | complete | yes |  |  |
| With documents | Q-045 | en | fact | complete | yes |  |  |
| With documents | Q-046 | fr | fact | complete | yes |  |  |
| With documents | Q-047 | fr | fact | complete | yes |  |  |
| With documents | Q-048 | fr | fact | complete | yes |  |  |
| With documents | Q-049 | fr | fact | complete | yes |  |  |
| With documents | Q-050 | fr | fact | unverified | yes |  |  |
| With documents | Q-051 | ru | fact | complete | yes |  |  |
| With documents | Q-052 | ru | fact | complete | yes |  |  |
| With documents | Q-053 | ru | fact | complete | yes |  |  |
| With documents | Q-054 | ru | fact | complete | yes |  |  |
| With documents | Q-055 | ru | fact | complete | yes |  |  |
| With documents | Q-056 | ar | fact | complete | yes |  |  |
| With documents | Q-057 | ar | fact | complete | yes |  |  |
| With documents | Q-058 | ar | fact | complete | no |  |  |
| With documents | Q-059 | ar | fact | complete | yes |  |  |
| With documents | Q-060 | ar | fact | complete | yes |  |  |
| With documents | Q-062 | hi | fact | complete | yes |  |  |
| With documents | Q-063 | hi | fact | not_found | no |  |  |
| With documents | Q-064 | hi | fact | complete | yes |  |  |
| With documents | Q-065 | hi | fact | complete | yes |  |  |
| With documents | Q-066 | zh | fact | complete | yes |  |  |
| With documents | Q-067 | zh | fact | complete | yes |  |  |
| With documents | Q-068 | zh | fact | complete | yes |  |  |
| With documents | Q-069 | zh | fact | complete | yes |  |  |
| With documents | Q-070 | zh | fact | complete | no |  |  |
| With documents | Q-071 | km | fact | complete | no |  |  |
| With documents | Q-072 | km | fact | complete | yes |  |  |
| With documents | Q-073 | km | fact | complete | yes |  |  |
| With documents | Q-074 | km | fact | complete | yes |  |  |
| With documents | Q-075 | km | fact | complete | yes |  |  |
| With documents | Q-076 | am | fact | complete | yes |  |  |
| With documents | Q-077 | am | fact | not_found | no |  |  |
| With documents | Q-078 | am | fact | complete | yes |  |  |
| With documents | Q-079 | am | fact | complete | yes |  |  |
| With documents | Q-080 | am | fact | complete | yes |  |  |
| With documents | Q-082 | en | unanswerable | not_found | yes |  |  |
| With documents | Q-083 | en | unanswerable | not_found | yes |  |  |
| With documents | Q-084 | fr | unanswerable | not_found | yes |  |  |
| With documents | Q-085 | fr | unanswerable | not_found | yes |  |  |
| With documents | Q-086 | ru | unanswerable | not_found | yes |  |  |
| With documents | Q-087 | ru | unanswerable | complete | no |  |  |
| With documents | Q-088 | ru | unanswerable | complete | no |  |  |
| With documents | Q-089 | ar | unanswerable | complete | no |  |  |
| With documents | Q-090 | ar | unanswerable | complete | no |  |  |
| With documents | Q-091 | hi | unanswerable | complete | no |  |  |
| With documents | Q-092 | hi | unanswerable | complete | no |  |  |
| With documents | Q-093 | zh | unanswerable | not_found | yes |  |  |
| With documents | Q-094 | zh | unanswerable | complete | no |  |  |
| With documents | Q-095 | zh | unanswerable | complete | no |  |  |
| With documents | Q-096 | km | unanswerable | not_found | yes |  |  |
| With documents | Q-097 | km | unanswerable | not_found | yes |  |  |
| With documents | Q-098 | am | unanswerable | not_found | yes |  |  |
| With documents | Q-099 | am | unanswerable | not_found | yes |  |  |
| With documents | Q-100 | am | unanswerable | complete | no |  |  |
| Without documents | Q-001 | en | list | not_found | no | P-001 P-002 P-003 P-004 P-026 P-027 P-033 P-034 P-035 P-036 P-037 P-038 P-039 P-040 P-041 P-042 P-043 P-044 |  |
| Without documents | Q-021 | en | list | not_found | no | P-016 P-082 P-083 |  |
| Without documents | Q-041 | en | fact | not_found | no |  |  |
| Without documents | Q-061 | hi | fact | not_found | no |  |  |
| Without documents | Q-081 | en | unanswerable | not_found | yes |  |  |
| Without documents | Q-002 | ru | list | not_found | no | P-001 P-002 P-003 P-004 P-026 P-027 P-033 P-034 P-035 P-036 P-037 P-038 P-039 P-040 P-041 P-042 P-043 P-044 |  |
| Without documents | Q-003 | fr | list | not_found | no | P-005 P-006 P-032 P-045 P-046 P-047 P-048 |  |
| Without documents | Q-004 | zh | list | not_found | no | P-005 P-006 P-032 P-045 P-046 P-047 P-048 |  |
| Without documents | Q-005 | ru | list | not_found | no | P-007 P-008 P-031 P-049 P-050 P-051 P-052 P-053 P-054 P-055 |  |
| Without documents | Q-006 | ar | list | not_found | no | P-007 P-008 P-031 P-049 P-050 P-051 P-052 P-053 P-054 P-055 |  |
| Without documents | Q-007 | en | list | not_found | no | P-009 P-056 P-057 P-058 P-059 P-060 |  |
| Without documents | Q-008 | km | list | not_found | no | P-009 P-056 P-057 P-058 P-059 P-060 |  |
| Without documents | Q-009 | am | list | not_found | no | P-010 P-061 P-062 P-063 P-064 P-065 |  |
| Without documents | Q-010 | hi | list | not_found | no | P-010 P-061 P-062 P-063 P-064 P-065 |  |
| Without documents | Q-011 | hi | list | not_found | no | P-011 P-066 P-067 P-068 P-069 P-070 |  |
| Without documents | Q-012 | fr | list | not_found | no | P-011 P-066 P-067 P-068 P-069 P-070 |  |
| Without documents | Q-013 | km | list | not_found | no | P-012 P-022 P-071 P-072 P-073 P-074 P-075 P-093 P-094 |  |
| Without documents | Q-014 | fr | list | not_found | no | P-012 P-022 P-071 P-072 P-073 P-074 P-075 P-093 P-094 |  |
| Without documents | Q-015 | hi | list | not_found | no | P-013 P-028 P-029 P-030 |  |
| Without documents | Q-016 | am | list | not_found | no | P-013 P-028 P-029 P-030 |  |
| Without documents | Q-017 | km | list | not_found | no | P-014 P-076 P-077 P-078 |  |
| Without documents | Q-018 | zh | list | not_found | no | P-014 P-076 P-077 P-078 |  |
| Without documents | Q-019 | fr | list | not_found | no | P-015 P-079 P-080 P-081 |  |
| Without documents | Q-020 | ar | list | not_found | no | P-015 P-079 P-080 P-081 |  |
| Without documents | Q-022 | am | list | not_found | no | P-016 P-082 P-083 |  |
| Without documents | Q-023 | am | list | not_found | no | P-017 P-084 P-085 |  |
| Without documents | Q-024 | ru | list | not_found | no | P-017 P-084 P-085 |  |
| Without documents | Q-025 | zh | list | not_found | no | P-018 P-086 P-087 |  |
| Without documents | Q-026 | hi | list | not_found | no | P-018 P-086 P-087 |  |
| Without documents | Q-027 | ru | list | not_found | no | P-019 P-088 P-089 |  |
| Without documents | Q-028 | km | list | not_found | no | P-019 P-088 P-089 |  |
| Without documents | Q-029 | ar | list | not_found | no | P-020 |  |
| Without documents | Q-030 | en | list | not_found | no | P-020 |  |
| Without documents | Q-031 | ar | list | not_found | no | P-021 P-090 P-091 P-092 |  |
| Without documents | Q-032 | km | list | not_found | no | P-021 P-090 P-091 P-092 |  |
| Without documents | Q-033 | ar | list | not_found | no | P-023 P-095 P-096 |  |
| Without documents | Q-034 | hi | list | not_found | no | P-023 P-095 P-096 |  |
| Without documents | Q-035 | ru | list | not_found | no | P-024 P-025 P-097 P-098 P-099 |  |
| Without documents | Q-036 | zh | list | not_found | no | P-024 P-025 P-097 P-098 P-099 |  |
| Without documents | Q-037 | zh | list | not_found | no | P-004 P-026 P-027 |  |
| Without documents | Q-038 | am | list | not_found | no | P-004 P-026 P-027 |  |
| Without documents | Q-039 | fr | list | not_found | no | P-022 P-093 P-094 |  |
| Without documents | Q-040 | en | list | not_found | no | P-022 P-093 P-094 |  |
| Without documents | Q-042 | en | fact | not_found | no |  |  |
| Without documents | Q-043 | en | fact | not_found | no |  |  |
| Without documents | Q-044 | en | fact | not_found | no |  |  |
| Without documents | Q-045 | en | fact | not_found | no |  |  |
| Without documents | Q-046 | fr | fact | not_found | no |  |  |
| Without documents | Q-047 | fr | fact | not_found | no |  |  |
| Without documents | Q-048 | fr | fact | not_found | no |  |  |
| Without documents | Q-049 | fr | fact | not_found | no |  |  |
| Without documents | Q-050 | fr | fact | not_found | no |  |  |
| Without documents | Q-051 | ru | fact | not_found | no |  |  |
| Without documents | Q-052 | ru | fact | not_found | no |  |  |
| Without documents | Q-053 | ru | fact | not_found | no |  |  |
| Without documents | Q-054 | ru | fact | not_found | no |  |  |
| Without documents | Q-055 | ru | fact | not_found | no |  |  |
| Without documents | Q-056 | ar | fact | not_found | no |  |  |
| Without documents | Q-057 | ar | fact | not_found | no |  |  |
| Without documents | Q-058 | ar | fact | not_found | no |  |  |
| Without documents | Q-059 | ar | fact | not_found | no |  |  |
| Without documents | Q-060 | ar | fact | not_found | no |  |  |
| Without documents | Q-062 | hi | fact | not_found | no |  |  |
| Without documents | Q-063 | hi | fact | not_found | no |  |  |
| Without documents | Q-064 | hi | fact | not_found | no |  |  |
| Without documents | Q-065 | hi | fact | not_found | no |  |  |
| Without documents | Q-066 | zh | fact | not_found | no |  |  |
| Without documents | Q-067 | zh | fact | not_found | no |  |  |
| Without documents | Q-068 | zh | fact | not_found | no |  |  |
| Without documents | Q-069 | zh | fact | not_found | no |  |  |
| Without documents | Q-070 | zh | fact | not_found | no |  |  |
| Without documents | Q-071 | km | fact | not_found | no |  |  |
| Without documents | Q-072 | km | fact | not_found | no |  |  |
| Without documents | Q-073 | km | fact | not_found | no |  |  |
| Without documents | Q-074 | km | fact | not_found | no |  |  |
| Without documents | Q-075 | km | fact | not_found | no |  |  |
| Without documents | Q-076 | am | fact | not_found | no |  |  |
| Without documents | Q-077 | am | fact | not_found | no |  |  |
| Without documents | Q-078 | am | fact | not_found | no |  |  |
| Without documents | Q-079 | am | fact | not_found | no |  |  |
| Without documents | Q-080 | am | fact | not_found | no |  |  |
| Without documents | Q-082 | en | unanswerable | not_found | yes |  |  |
| Without documents | Q-083 | en | unanswerable | not_found | yes |  |  |
| Without documents | Q-084 | fr | unanswerable | not_found | yes |  |  |
| Without documents | Q-085 | fr | unanswerable | not_found | yes |  |  |
| Without documents | Q-086 | ru | unanswerable | not_found | yes |  |  |
| Without documents | Q-087 | ru | unanswerable | not_found | yes |  |  |
| Without documents | Q-088 | ru | unanswerable | not_found | yes |  |  |
| Without documents | Q-089 | ar | unanswerable | not_found | yes |  |  |
| Without documents | Q-090 | ar | unanswerable | not_found | yes |  |  |
| Without documents | Q-091 | hi | unanswerable | not_found | yes |  |  |
| Without documents | Q-092 | hi | unanswerable | not_found | yes |  |  |
| Without documents | Q-093 | zh | unanswerable | not_found | yes |  |  |
| Without documents | Q-094 | zh | unanswerable | not_found | yes |  |  |
| Without documents | Q-095 | zh | unanswerable | not_found | yes |  |  |
| Without documents | Q-096 | km | unanswerable | not_found | yes |  |  |
| Without documents | Q-097 | km | unanswerable | not_found | yes |  |  |
| Without documents | Q-098 | am | unanswerable | not_found | yes |  |  |
| Without documents | Q-099 | am | unanswerable | not_found | yes |  |  |
| Without documents | Q-100 | am | unanswerable | not_found | yes |  |  |

# First full run, 2026-12-26

Claude Haiku 5.5, full dataset, 100 test questions, on GitHub. Copied from the log of the run, because the answers themselves could not be stored; only those of the 5 trial questions are in `haiku.jsonl`. Judged by code, not checked by hand.

| Result | With documents | Without documents |
|---|---|---|
| Correct answers | 65 of 100 (65%) | 20 of 100 (20%) |
| – one fact | 34 of 40 (85%) | 0 of 40 (0%) |
| – lists of problems | 23 of 40 (58%) | 0 of 40 (0%) |
| – not answerable, "not found" is right | 8 of 20 (40%) | 20 of 20 (100%) |
| Planted problems found at least once | 89 of 99 (90%) | 0 of 99 (0%) |
| Planted problems found, each question counted | 180 of 210 (86%) | 0 of 210 (0%) |
| False alarms, share of everything reported | 44 of 224 (20%) | - |
| Citations that are valid | 466 of 470 (99%) | - |
| Answers with at least one valid source | 85 of 88 (97%) | - |
| Correct in en | 9 of 13 (69%) | 3 of 13 (23%) |
| Correct in ru | 6 of 13 (46%) | 3 of 13 (23%) |
| Correct in fr | 10 of 12 (83%) | 2 of 12 (17%) |
| Correct in zh | 7 of 13 (54%) | 3 of 13 (23%) |
| Correct in ar | 8 of 12 (67%) | 2 of 12 (17%) |
| Correct in km | 9 of 12 (75%) | 2 of 12 (17%) |
| Correct in am | 10 of 13 (77%) | 3 of 13 (23%) |
| Correct in hi | 6 of 12 (50%) | 2 of 12 (17%) |
| Average time per question | 10 s | 1 s |
| Average cost per question | $0.0022 | $0.0001 |
| How the answers ended | complete 85, failed 1, not_found 11, unverified 3 | not_found 100 |

| Run | Question | Language | Kind | Ended | Correct | Not found | False alarms |
|---|---|---|---|---|---|---|---|
| With documents | Q-001 | en | list | complete | no | P-034 |  |
| With documents | Q-021 | en | list | complete | yes |  |  |
| With documents | Q-041 | en | fact | complete | yes |  |  |
| With documents | Q-061 | hi | fact | complete | yes |  |  |
| With documents | Q-081 | en | unanswerable | complete | no |  |  |
| With documents | Q-002 | ru | list | complete | no | P-034 |  |
| With documents | Q-003 | fr | list | complete | yes |  |  |
| With documents | Q-004 | zh | list | complete | yes |  |  |
| With documents | Q-005 | ru | list | complete | no |  | RS20240148, FW20240091, SG-2024-0036, BA-2024-0218, BA-2024-0260 |
| With documents | Q-006 | ar | list | complete | yes |  |  |
| With documents | Q-007 | en | list | complete | yes |  |  |
| With documents | Q-008 | km | list | complete | no | P-009 P-056 P-057 P-058 P-059 P-060 | FW20240091, КР-2024-0195, APH20240230, NQ-2024-0205, NQ-2024-0291, NQ-2024-0513 |
| With documents | Q-009 | am | list | complete | yes |  |  |
| With documents | Q-010 | hi | list | complete | yes |  |  |
| With documents | Q-011 | hi | list | complete | no |  | FW20250226, AM-2025-0960, DJ20251070, КД-2025-0843, BS/20251297 |
| With documents | Q-012 | fr | list | complete | no |  | FW20250226, AM-2025-0960, DJ20251070, КД-2025-0843, BS/20251297 |
| With documents | Q-013 | km | list | complete | yes |  |  |
| With documents | Q-014 | fr | list | unverified | yes |  |  |
| With documents | Q-015 | hi | list | complete | no |  | PAY-00185, PAY-00216, PAY-00502, PAY-00607, PAY-00743, PAY-01248, PAY-01261, PAY-01741, PAY-01943 |
| With documents | Q-016 | am | list | complete | yes |  |  |
| With documents | Q-017 | km | list | complete | yes |  |  |
| With documents | Q-018 | zh | list | complete | yes |  |  |
| With documents | Q-019 | fr | list | complete | yes |  |  |
| With documents | Q-020 | ar | list | complete | yes |  |  |
| With documents | Q-022 | am | list | complete | yes |  |  |
| With documents | Q-023 | am | list | complete | yes |  |  |
| With documents | Q-024 | ru | list | failed | no | P-017 P-084 P-085 |  |
| With documents | Q-025 | zh | list | complete | no |  | Raghunesh Tolwani, Sokunthy Prakmeas, Tamimar Jalloudi |
| With documents | Q-026 | hi | list | complete | no |  | Raghunesh Tolwani, Sokunthy Prakmeas, Tamimar Jalloudi |
| With documents | Q-027 | ru | list | complete | yes |  |  |
| With documents | Q-028 | km | list | complete | yes |  |  |
| With documents | Q-029 | ar | list | complete | yes |  |  |
| With documents | Q-030 | en | list | complete | yes |  |  |
| With documents | Q-031 | ar | list | complete | no | P-021 P-090 P-091 P-092 |  |
| With documents | Q-032 | km | list | complete | no | P-021 P-090 P-091 P-092 |  |
| With documents | Q-033 | ar | list | complete | yes |  |  |
| With documents | Q-034 | hi | list | complete | no |  | Gleb Sosnarev, Bai Xiruo |
| With documents | Q-035 | ru | list | complete | no | P-024 P-025 P-097 P-098 P-099 |  |
| With documents | Q-036 | zh | list | complete | no | P-024 P-025 P-097 P-098 P-099 |  |
| With documents | Q-037 | zh | list | complete | no | P-026 | Ciments Orvelle SARL |
| With documents | Q-038 | am | list | complete | yes |  |  |
| With documents | Q-039 | fr | list | complete | no |  | Yasmira Al-Tamrani, Sreyneath Duongchay, Oswin Tarrabrook, Gaspard Meuniérol, Cheng Yifan |
| With documents | Q-040 | en | list | complete | yes |  |  |
| With documents | Q-042 | en | fact | complete | no |  |  |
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
| With documents | Q-070 | zh | fact | not_found | no |  |  |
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
| With documents | Q-082 | en | unanswerable | complete | no |  |  |
| With documents | Q-083 | en | unanswerable | not_found | yes |  |  |
| With documents | Q-084 | fr | unanswerable | not_found | yes |  |  |
| With documents | Q-085 | fr | unanswerable | not_found | yes |  |  |
| With documents | Q-086 | ru | unanswerable | complete | no |  |  |
| With documents | Q-087 | ru | unanswerable | complete | no |  |  |
| With documents | Q-088 | ru | unanswerable | complete | no |  |  |
| With documents | Q-089 | ar | unanswerable | complete | no |  |  |
| With documents | Q-090 | ar | unanswerable | complete | no |  |  |
| With documents | Q-091 | hi | unanswerable | not_found | yes |  |  |
| With documents | Q-092 | hi | unanswerable | complete | no |  |  |
| With documents | Q-093 | zh | unanswerable | not_found | yes |  |  |
| With documents | Q-094 | zh | unanswerable | complete | no |  |  |
| With documents | Q-095 | zh | unanswerable | unverified | no |  |  |
| With documents | Q-096 | km | unanswerable | not_found | yes |  |  |
| With documents | Q-097 | km | unanswerable | not_found | yes |  |  |
| With documents | Q-098 | am | unanswerable | not_found | yes |  |  |
| With documents | Q-099 | am | unanswerable | complete | no |  |  |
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

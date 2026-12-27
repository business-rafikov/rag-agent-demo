<?php

declare(strict_types=1);

/** Limits for questions, spending and requests. Meaning: claude/main/security.md. */
return [
    'cost_per_question' => env('AI_MAX_COST_PER_QUESTION_USD', 0.5),
    'daily_budget' => env('AI_DAILY_BUDGET_USD', 2),
    'monthly_budget' => env('AI_MONTHLY_BUDGET_USD', 30),
    'question_chars' => (int) env('AI_MAX_QUESTION_CHARS', 1000),
    'output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 8000),
    // If the money for a question allows less than this for its last answer, no answer is given.
    'short_output_tokens' => (int) env('AI_MIN_OUTPUT_TOKENS', 1500),
    'steps' => (int) env('AI_MAX_STEPS', 12),
    'tool_result_chars' => (int) env('AI_MAX_TOOL_RESULT_CHARS', 12000),
    'conversation_questions' => (int) env('AI_MAX_CONVERSATION_QUESTIONS', 10),
    'user_minute' => (int) env('AI_MAX_REQUESTS_PER_USER_MINUTE', 3),
    'ip_minute' => (int) env('AI_MAX_REQUESTS_PER_IP_MINUTE', 6),
    'user_day' => (int) env('AI_MAX_REQUESTS_PER_USER_DAY', 10),
    'ip_day' => (int) env('AI_MAX_REQUESTS_PER_IP_DAY', 20),
    'retries' => (int) env('AI_MAX_RETRIES', 1),
    'findings_per_question' => (int) env('AI_MAX_FINDINGS_PER_QUESTION', 5),
    'sql_rows' => (int) env('SQL_MAX_ROWS', 100),
    'sql_seconds' => (int) env('SQL_MAX_SECONDS', 5),
    // Requests to the web application per minute, also those that cost nothing
    'requests_minute' => (int) env('MAX_REQUESTS_PER_MINUTE', 300),
    'state_minute' => (int) env('MAX_START_REQUESTS_PER_MINUTE', 120),
    'login_minute' => (int) env('MAX_LOGINS_PER_MINUTE', 10),
    'exports_minute' => (int) env('MAX_EXPORTS_PER_MINUTE', 5),
    // A question without an end after this time counts as interrupted, and the money reserved for it as spent.
    'stale_minutes' => (int) env('AI_STALE_MINUTES', 120),
];

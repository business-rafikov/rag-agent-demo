<?php

declare(strict_types=1);

/** Search by meaning and by keywords. Tested values: claude/features/language-search.md. */
return [
    // Best passages taken from each index before the lists are merged
    'candidates' => (int) env('SEARCH_CANDIDATES', 30),
    // Reduces the advantage of the first places when lists are merged. 10 was better than the usual 60 in our test.
    'rank_constant' => 10,
    // Codes such as "PO-2024-4667" count most. Tested values: claude/features/language-search.md
    'weights' => ['meaning' => 1.0, 'codes' => 3.0, 'words' => 1.0],
    // Drafts and documents not valid on the date in question move down by this factor.
    'doubtful' => 0.6,
    'results' => (int) env('SEARCH_RESULTS', 8),
    // Words of a question: shortest and largest number.
    'words' => ['min' => 3, 'max' => 40],
    // Largest number of pieces of a question without spaces, and of passages found with them before filters apply
    'pieces' => 60,
    'piece_results' => 200,
    // Passages compared in detail after the lists are merged
    'merged' => 60,
    // Other versions of a contract, rule or price list named next to a passage
    'versions' => 5,
];

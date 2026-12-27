<?php

declare(strict_types=1);

/** Sizes and tolerances of the agent's tools. Lengths are in characters. Which tools exist: agent.php. */
return [
    'search_chars' => 500,
    'sql_chars' => 4000,
    'sql_value_chars' => 500,
    'sql_error_chars' => 2000,
    'calculation_chars' => 1000,
    'document_passages' => 60,
    // compare_documents: largest number of documents; passages looked through, shown, and their length
    'compare_documents' => 6,
    'compare_same_number' => 3,
    'compare_look' => 40,
    'compare_show' => 4,
    'compare_chars' => 700,
    // save_finding
    'finding' => ['title' => 300, 'explanation' => 3000, 'law' => 200, 'amount' => 100_000_000, 'evidence' => 20, 'quote' => 2000],
    // Shorter texts are not accepted as a quote.
    'quote_min' => 2,
    // Shorter quotes stand in many passages, so they count only with the right passage number.
    'quote_chars' => 12,
    // Differences up to these values come from rounding and are not reported.
    'rounding' => ['quantity' => 0.0005, 'price' => 0.0005, 'sum' => 0.015, 'total' => 0.005],

    // Calculator of the agent: nested brackets, and decimals of the result
    'calculator' => ['depth' => 50, 'decimals' => 6],
];

<?php

declare(strict_types=1);

/** The invented company of the dataset. */
return [
    'name' => 'Meridian Habitat Group',
    'currency' => 'VCR',
    // Other ways to write the currency after an amount, as parts of a search pattern
    'currency_words' => ['crowns?', 'крон\w*', '元'],
    // Beginning of the numbers of orders and delivery notes, as in "PO-2024-4667"
    'number_prefixes' => ['order' => 'PO', 'note' => 'DN'],
    // Dates outside this period are taken for reading errors.
    'earliest_date' => '2019-01-01',
    'latest_date' => '2099-12-31',
];

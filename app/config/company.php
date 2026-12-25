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
    // Patterns of tax numbers and of contract numbers
    'tax_number' => '/[A-Z]{3}-?\d{3,5}-?[A-Z]{3}/',
    'contract_number' => '/\b[A-Z]{1,3}-\d{4}-\d{2,4}\b/',
    // Dates outside this period are taken for reading errors.
    'earliest_date' => '2019-01-01',
    'latest_date' => '2099-12-31',
    // Larger numbers are reading errors too, for example two columns of a scan that were read as one.
    'largest_number' => 10_000_000,
];

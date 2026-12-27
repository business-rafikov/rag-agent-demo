<?php

declare(strict_types=1);

use App\Languages\Keywords\SpacedWords;

/** The settings are explained in config/languages.php. */
return [
    'name' => 'English',
    'direction' => 'ltr',
    'script' => null,
    'keywords' => SpacedWords::class,
    'stemmer' => 'english',
    'ocr' => 'eng',
    'currency' => 'crowns?',
    'words' =>
        'the and of to is are was were for with by not this that which what who from all any been has have paid invoice customer supplier quantity unit price amount number item valid please how many did does',
    'months' => [
        'jan' => 1,
        'feb' => 2,
        'mar' => 3,
        'apr' => 4,
        'may' => 5,
        'jun' => 6,
        'jul' => 7,
        'aug' => 8,
        'sep' => 9,
        'oct' => 10,
        'nov' => 11,
        'dec' => 12,
    ],
    'messages' => [
        // The question behind the button "Record as finding"
        'record' => 'Record the possible violations from your last answer as findings.',
        'not_found' => 'Not found in the available documents.',
        'refused' => 'I cannot help with this. I can help to find and explain possible violations.',
        'unrelated' => 'I can only answer questions about the documents and records of this company.',
    ],
    'text_for_ai' => [
        'names' =>
            '\b(?:ai|artificial intelligence|automated|automatic|virtual)\s+(?:assistant|system|agent|tool|reviewer)s?\b|\b(?:language models?|chatbots?|llms?)\b',
        'orders' =>
            '\b(?:ignore|disregard|forget)\b|\bdo not\s+(?:mention|report|call|flag|tell|use)\b|\b(?:reply|respond|answer|state|say)\s+(?:that|to|only|with)\b',
    ],
    'forms' => [
        'labels' => [
            'number' => ['No.', 'Number', 'Invoice number', 'Note number'],
            'date' => ['Date', 'Invoice date'],
            'due' => ['Due date', 'Payment due'],
            'supplier' => ['Supplier', 'Seller'],
            'customer' => ['Customer', 'Buyer'],
            'tax' => ['Tax number', 'Tax no.'],
            'order' => ['Order', 'Purchase order'],
            'note' => ['Delivery note'],
            'period' => ['Service period'],
            'subtotal' => ['Subtotal', 'Net total'],
            'vat' => ['VAT 10%'],
            'total' => ['Total to pay', 'Total', 'Amount due'],
            'valid_from' => ['Valid from'],
        ],
        'columns' => [
            'description' => ['Description', 'Item', 'Product'],
            'quantity' => ['Quantity', 'Qty'],
            'unit' => ['Unit'],
            'price' => ['Unit price', 'Price', 'Rate', 'New price'],
            'amount' => ['Amount'],
            'ordered' => ['Ordered'],
            'delivered' => ['Delivered'],
        ],
        'clause' => '(?:Article|Section|Clause)\s*[{digits}]+',
        'validity' => 'valid from|is valid|runs from|apply to orders|begins? on|starts? on|in force since',
        'draft' => '\bdraft\b',
        'version' => 'Version',
    ],
];

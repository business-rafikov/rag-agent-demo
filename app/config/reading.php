<?php

declare(strict_types=1);

/**
 * How the import recognises text, tables and values. These numbers were measured on the sample; they are not in .env,
 * because every change needs a new import (increase import.version in demo.php) and a new check: evaluation/README.md.
 */
return [
    // Length of a passage in characters
    // A passage that is too long is cut at a line or sentence, but never before this part of its length.
    'passage' => ['max' => 1600, 'min' => 60, 'cut_from' => 1 / 3, 'table_cells' => 3],

    // Similarity from 0 to 1 from which two spellings count as the same
    'similarity' => ['label' => 0.93, 'label_in_scan' => 0.72, 'supplier' => 0.82, 'product' => 0.8],

    // Labels on forms: shortest word that is compared by similarity, longest text that can be a label
    // "before_colon": longest text before a colon that is compared with the labels
    'label' => ['compare_from' => 4, 'max' => 45, 'before_colon' => 70],
    // Different column headings that make a row the head of a table; with a price and a description fewer are enough
    'headings' => ['any' => 3, 'with_price' => 2],
    // Shortest name of a property
    'property_letters' => 6,
    // Shortest name that is recognised in a text; exceptions by script: name_letters in languages.php
    'name_letters' => 6,
    // The employee of an employment contract is named within the first characters.
    'contract_beginning' => 450,
    // Distance in points up to which a separate text belongs to a product line
    'line_distance' => 25,
    // Difference up to which a calculated and a printed amount count as equal
    'rounding' => 0.02,
    // Confidence of text recognition from which a scanned delivery note counts as certain
    'certain_from' => 85,
    // A cell of a Word table with more letters is a text of its own, for example one language of a bilingual contract.
    'word_cell' => 90,

    // Which languages a text contains
    'detection' => [
        // Script of the languages that are recognised by their words, because several share it
        'main_script' => 'Latin',
        // Different typical words needed for a language in the Latin script, and its smallest part of all such words
        'words' => 2,
        'words_part' => 0.25,
        // Smallest number of letters, and smallest part of the whole text
        'letters' => 12,
        'part' => 0.035,
        // A question: smallest number of letters, and their number compared with Latin letters
        'question_letters' => 3,
        'question_part' => 0.5,
    ],

    // Distances on a page, as a part of the height of the letters
    'layout' => [
        // Gap that begins a new table cell
        'cell_gap' => 0.85,
        // Words belong to one row up to this distance of their middles; letters higher than row_height points count as that high.
        'row_distance' => 0.45,
        'row_height' => 16,
        // Height of a line above and under its baseline, as a part of the font size
        'line' => ['above' => 0.8, 'under' => 0.2],
        // Smallest shared height of words in one row, and shared width from which a word stands below another
        'same_row' => 0.5,
        'below' => 0.3,
        // Gap that begins a new word. Letters of languages with "wide_letters" have larger gaps inside a word.
        'word_gap' => 0.17,
        'word_gap_wide' => 0.225,
        // Largest gap between the thousands of one number: "5 404,00"
        'thousands_gap' => 0.35,
    ],

    // Scanned pages
    'ocr' => [
        // A page with fewer letters is read as a scan.
        'page_letters' => 20,
        'dpi' => 200,
        // Larger pages are refused.
        'pixels' => 60_000_000,
        // Straightening: width of the small copy, border that is ignored and step between points (pixels), brightness (0-255) below which a point is dark
        'angle' => [
            'width' => 827,
            'border' => 30,
            'step' => 3,
            'dark' => 200,
            // Tested angles: steps to each side and their size in degrees, first roughly, then exactly
            'search' => [['steps' => 10, 'size' => 0.3], ['steps' => 2, 'size' => 0.1]],
            'smallest' => 0.1,
        ],
        // Confidence (0-100) from which a word is used
        'confidence' => ['word' => 30, 'code' => 40, 'number' => 60],
        // Words with a lower confidence are left out completely.
        'lowest' => 5,
        // Codes such as "PO-2025-8498" and numbers, which the model of the first language reads best
        'code' => '/^[A-Z]{2,3}[-\/]?\d[\d\-\/A-Z]{5,}[.:]?$/',
        'number' => '/^\d[\d.,\/-]*%?$/',
        // How Tesseract looks for text on the page (3: finds columns and lines itself), and its time limit
        'page_mode' => 3,
        'seconds' => 120,
        // Shared area from which two words stand at the same place; a wider word than this is not a number
        'same_place' => 0.5,
        'wider' => 1.5,
        // Letters needed to recognise the script: number, and part of all letters
        'script_letters' => 15,
        'script_part' => 0.1,
    ],
];

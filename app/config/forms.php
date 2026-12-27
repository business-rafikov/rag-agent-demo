<?php

declare(strict_types=1);

/**
 * General rules for reading documents. {words} stands for the words of all languages, which are in "forms" of
 * each file in languages/.
 */
return [
    // Characters between a label and its value; Chinese and Arabic forms can use the wide one.
    'colons' => ':：',

    // A line in two writing directions, as a PDF gives it: "الرقم / SF-2024-0107 :.No". Parts: label, value, second label
    'two_directions' => '#^(\D{2,40}?)\s*/\s*(\S*\d.*?)\s*:\s*\.?([^:\d]{2,40})$#u',

    // A price without a table: "Scaffolding rental | 47.60 VCR / day". Parts: price, unit
    'price_per_unit' => '#^([^/]*\d[^/]*)/\s*(\D{1,30})$#u',

    // Signs for "number", which would be lost when labels are compared, and signs that are left out
    'signs' => ['№' => 'numero', 'N°' => 'numero', 'N º' => 'numero', 'No.' => 'numero', '%' => ''],

    // The beginning of a clause: "1. ", "Article 2", "第三条". {digits} stands for the digits of all scripts.
    'clause' => '/^(?:[{digits}]{1,2}(?:\.\d{1,2})?[.)។]\s|{words})/u',
    // A clause about the time for which a contract, rule or price list is valid
    'validity' => '/{words}/iu',
    'draft' => '/{words}/iu',
    'draft_file' => '/draft/i',
    // The word and the number after it
    'version' => '/(?:{words})\s*([\d.]+)/iu',
];

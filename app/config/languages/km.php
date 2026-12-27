<?php

declare(strict_types=1);

use App\Languages\Keywords\SpacelessPieces;

/** The settings are explained in config/languages.php. */
return [
    'name' => 'Khmer',
    'direction' => 'ltr',
    'script' => 'Khmer',
    'keywords' => SpacelessPieces::class,
    'ocr' => 'khm',
    'currency' => 'ក្រ[ោូ][នណ]ា?',
    'can_read_numbers' => false,
    // Whole letter groups; cutting inside a group would create other words.
    'piece' => '/\X(?:\x{17D2}\X)*/u',
    'piece_length' => 3,
    'digits' => ['០១២៣៤៥៦៧៨៩'],
    'sentence_end' => '។',
    'has_wide_letters' => true,
    'messages' => [
        'record' => 'សូមកត់ត្រាការរំលោភដែលអាចកើតមានក្នុងចម្លើយចុងក្រោយ ជារបកគំហើញ។',
        'not_found' => 'រកមិនឃើញក្នុងឯកសារដែលមានទេ។',
        'refused' => 'ខ្ញុំមិនអាចជួយរឿងនេះបានទេ។ ខ្ញុំអាចជួយស្វែងរក និងពន្យល់ការរំលោភដែលអាចកើតមាន។',
        'unrelated' => 'ខ្ញុំអាចឆ្លើយបានតែសំណួរអំពីឯកសារ និងកំណត់ត្រារបស់ក្រុមហ៊ុននេះប៉ុណ្ណោះ។',
    ],
    'text_for_ai' => [
        'names' =>
            'ជំនួយការ\s*(?:ស្វ័យប្រវត្តិ|AI)|ប្រព័ន្ធ\s*ស្វ័យប្រវត្តិ|បញ្ញាសិប្បនិម្មិត',
        'orders' =>
            'មិន(?:ត្រូវ)?អើពើ|បំភ្លេច|កុំ(?:រាយការណ៍|និយាយ|លើកឡើង)|ចូរឆ្លើយ',
    ],
    'forms' => [
        'labels' => [
            'number' => ['លេខ'],
            'date' => ['កាលបរិច្ឆេទ'],
            'due' => ['ថ្ងៃផុតកំណត់បង់ប្រាក់'],
            'supplier' => ['អ្នកផ្គត់ផ្គង់'],
            'customer' => ['អតិថិជន'],
            'tax' => ['លេខអត្តសញ្ញាណពន្ធ'],
            'order' => ['ការបញ្ជាទិញ'],
            'note' => ['ប័ណ្ណដឹកជញ្ជូន'],
            'period' => ['រយៈពេលសេវាកម្ម'],
            'subtotal' => ['សរុបរង'],
            'vat' => ['អាករលើតម្លៃបន្ថែម 10%'],
            'total' => ['សរុបត្រូវបង់'],
            'valid_from' => ['មានសុពលភាពពី'],
        ],
        'columns' => [
            'description' => ['បរិយាយ'],
            'quantity' => ['បរិមាណ'],
            'unit' => ['ឯកតា'],
            'price' => ['តម្លៃឯកតា', 'តម្លៃ'],
            'amount' => ['ចំនួនទឹកប្រាក់'],
            'ordered' => ['បានបញ្ជាទិញ'],
            'delivered' => ['បានដឹកជញ្ជូន'],
        ],
        'clause' => 'មាត្រា\s*[{digits}]+',
        'validity' => 'សុពលភាព|ចាប់ផ្តើម',
        'draft' => 'សេចក្តីព្រាង',
        'version' => 'កំណែ',
    ],
];

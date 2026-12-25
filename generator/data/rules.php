<?php

declare(strict_types=1);

/** Company rules. Version 1 is outdated and was left in the folder. */
return [
    [
        'file' => 'purchasing_and_cash_rules',
        'version' => '1.0',
        'date' => '2023-02-01',
        'format' => 'docx',
        'title' => 'Purchasing and Cash Rules',
        'sections' => [
            ['1. Purpose', 'These rules apply to all purchases and cash payments of Meridian Habitat Group.'],
            [
                '2. Price changes',
                'The Managing Director may accept a price increase by telephone. A short note to the Finance Manager is sufficient.',
            ],
            ['3. Invoices', 'Invoices are paid within 30 days. The delivery note is attached if available.'],
            [
                '4. Cash',
                'Cash payments up to 8,000 VCR are permitted. They are entered in the cash ledger at the end of the month.',
            ],
            ['5. Site staff', 'The site office may store personal documents of workers on request.'],
        ],
    ],
    [
        'file' => 'purchasing_and_cash_rules_2',
        'version' => '2.0',
        'date' => '2024-01-02',
        'format' => 'pdf',
        'title' => 'Purchasing and Cash Rules',
        'sections' => [
            [
                '1. Purpose',
                'These rules apply to all purchases and cash payments of Meridian Habitat Group. They replace version 1.0 of 1 February 2023.',
            ],
            [
                '2. Price changes',
                'A price increase is valid only with an amendment signed by the supplier and by the Finance Manager. Agreements by telephone or e-mail are not valid.',
            ],
            [
                '3. Invoices',
                'Before payment, the Procurement Officer compares each invoice with the contract or price list and with the signed delivery note. Duplicate invoices are rejected.',
            ],
            [
                '4. Cash',
                'A single cash payment may not exceed 5,000 VCR. Every cash payment is entered in the cash ledger on the same day, at the latest on the next working day.',
            ],
            [
                '5. Personal documents',
                'Passports and identity cards are returned to workers on the same day. They are never stored.',
            ],
            [
                '6. Deductions from wages',
                'Except for income tax, nothing is deducted without a consent form signed by the worker.',
            ],
        ],
    ],
];

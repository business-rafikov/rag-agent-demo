<?php

declare(strict_types=1);

/** Laws of the invented Republic of Valdoria. They follow no real legal system. */
return [
    'labour_protection_act' => [
        'title' => 'Labour Protection Act (LPA)',
        'date' => '2019-04-02',
        'articles' => [
            [
                1,
                'Scope',
                'This Act applies to every person who works for an employer in the Republic of Valdoria, whatever the person’s origin or language.',
            ],
            [
                3,
                'Written contract',
                'The employer and the worker sign a written contract before the first working day. The contract states the hourly rate or monthly salary and is written in a language the worker understands. The worker receives a copy.',
            ],
            [
                5,
                'Working hours',
                'Normal working time is 8 hours per day, Monday to Friday. All further hours are overtime. The employer records the hours of every working day.',
            ],
            [
                6,
                'Overtime',
                'Each hour of overtime is paid at no less than 1.5 times the contract rate, together with the wage of the month in which it was worked.',
            ],
            [
                8,
                'Payment of wages',
                'The wage of a month is paid in full no later than the 5th day of the following month.',
            ],
            [
                9,
                'Contract rate',
                'No worker may be paid less than the rate in the signed contract. An agreement to accept less is void.',
            ],
            [
                11,
                'Deductions',
                'The employer deducts income tax of 10% of the gross wage. Any other deduction needs the worker’s prior written consent and may not exceed 10% of the gross wage in a month. Fines and penalties may never be deducted from wages.',
            ],
            [
                14,
                'Identity documents',
                'An employer may inspect and copy a passport or other identity document but returns it on the same day. Keeping such a document is prohibited, even with the worker’s consent.',
            ],
            [
                17,
                'Safety training',
                'Every person who works on a construction site completes safety training before the first working day and again at least every 12 months. The employer keeps a record of each training.',
            ],
            [19, 'Records', 'Contracts, time records, wage records and training records are kept for 6 years.'],
        ],
    ],
    'accounting_and_cash_act' => [
        'title' => 'Accounting and Cash Act (ACA)',
        'date' => '2017-09-18',
        'articles' => [
            [2, 'Currency', 'Accounts are kept in Valdorian crowns (VCR).'],
            [
                4,
                'Cash ledger',
                'Every payment received or made in cash is entered in the cash ledger no later than the next working day.',
            ],
            [
                5,
                'One payment, one amount',
                'The amount of a payment is the same in the payment record, in the cash ledger and on the receipt. Keeping two versions of one payment is prohibited.',
            ],
            [6, 'Cash limit', 'A single cash payment may not exceed 5,000 VCR.'],
            [7, 'Receipts', 'Whoever receives cash gives a receipt on the same day.'],
            [
                9,
                'Content of an invoice',
                'An invoice, on paper or electronic, states: its number and date, the name and tax number of the supplier, the customer, a description, the quantity, the unit price, the VAT and the total.',
            ],
            [
                10,
                'Correct totals',
                'The total of an invoice equals the sum of its lines plus VAT of 10%. An invoice with a wrong total is returned to the supplier before payment.',
            ],
            [
                11,
                'Payment of invoices',
                'An invoice is paid only once. An invoice for goods is paid only for the quantity confirmed on a signed delivery note.',
            ],
            [
                12,
                'Agreed prices',
                'A price above the contract or the valid price list is payable only after both parties have signed a written amendment. Agreement by telephone or e-mail is not sufficient.',
            ],
            [15, 'Records', 'Invoices, delivery notes, receipts and ledgers are kept for 8 years.'],
        ],
    ],
    'property_transactions_act' => [
        'title' => 'Property Transactions Act (PTA)',
        'date' => '2020-01-27',
        'articles' => [
            [1, 'Scope', 'This Act applies to the sale and the lease of apartments in the Republic of Valdoria.'],
            [
                3,
                'Full price in the contract',
                'A sale contract states the full price that the buyer pays, including every part paid in cash. A contract with a lower price than the one actually paid is prohibited.',
            ],
            [4, 'Discounts', 'A discount from the list price is permitted if the reason is recorded in writing.'],
            [
                5,
                'Rent',
                'The landlord may not collect more than the rent stated in the lease. A change of the rent needs an amendment signed by both parties.',
            ],
            [6, 'Deposit', 'A deposit may not exceed two monthly rents.'],
            [7, 'Receipts for rent', 'The landlord gives the tenant a receipt for each rent payment made in cash.'],
        ],
    ],
];

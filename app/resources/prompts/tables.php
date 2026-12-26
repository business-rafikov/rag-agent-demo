<?php

declare(strict_types=1);

/** What the tables of query_database contain, for the AI model. The columns are added by the code. */
return [
    // Buildings
    'properties' => 'the buildings of the company',
    'units' => 'all apartments, one row each, sold or not, with area and list price',
    'leases' => 'rented apartments, tenants, agreed rent and deposit',
    'sales' => 'sold apartments, buyers and the price in the contract. A buyer who paid more than that may only show in e-mails',
    // Employees
    'employees' => 'all employees; department is office or site',
    'employment_contracts' => 'agreed wages; valid_from and valid_to matter, because wages change',
    'trainings' => 'safety trainings; the newest training_date of an employee counts',
    'timesheets' => 'worked hours, one row per day and employee',
    'payroll' => 'monthly wages; period looks like "2025-06"; a wage without paid_date was not paid',
    'payroll_deductions' => 'deductions from wages; consent_reference is empty if no written consent is recorded',
    // Purchasing, as recorded by the company
    'suppliers' => 'one supplier can be recorded twice with the same tax_number',
    'supplier_aliases' => 'other spellings of supplier names',
    'products' => 'goods and services',
    'orders' => 'orders to suppliers; order_date decides which contract or price list applies',
    'order_lines' => 'ordered quantities and prices',
    'invoices' =>
        'recorded invoices. Typing errors happen here: before you call a total wrong, compare it with doc_totals of the invoice document. Invoices for services have no delivery_note_number',
    'invoice_lines' => 'recorded lines of invoices',
    // Money
    'payments' => 'all payments; direction is in or out, method is bank or cash; linked to an invoice, a lease or a sale',
    'cash_ledger' => 'the cash book; payment_reference is payments.reference',
    // Values read from the documents
    'documents' =>
        'all files; id is the document ID for get_document; is_draft = 1 is an unsigned draft; type tells invoice (PDF) from einvoice (XML); doc_number is the number of the invoice or delivery note itself',
    'doc_parties' => 'names and tax numbers written in the documents',
    'doc_lines' =>
        'lines in the documents. In contracts and price lists unit_price is the agreed price. The version valid on orders.order_date counts, not on the date of the invoice; in delivery notes quantity is the delivered quantity',
    'doc_totals' =>
        'numbers and sums written in the documents. order_number links delivery notes and invoices to orders. One order can be delivered in several parts, so add up all delivery notes of the order before you compare',
];

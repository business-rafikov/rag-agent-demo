<?php

declare(strict_types=1);

use App\Enums\DocumentStatus;
use App\Tools\Calculate;
use App\Tools\CompareDocuments;
use App\Tools\GetDocument;
use App\Tools\QueryDatabase;
use App\Tools\SaveFinding;
use App\Tools\SearchDocuments;

/** What the agent can use. Providers of AI: providers.php. Limits: limits.php. */
return [
    // File in resources/prompts with the instructions
    'prompt' => 'agent',

    // Blocks questions that do not concern the company, and answers for which nothing was read: claude/main/security.md
    'is_business_only' => true,

    'tools' => [
        SearchDocuments::class,
        GetDocument::class,
        QueryDatabase::class,
        CompareDocuments::class,
        Calculate::class,
        SaveFinding::class,
    ],

    /*
     * The only data that SQL written by the AI model can read. The worker creates one view for each entry in the schema "agent"
     * at every start. Remove a view by hand after removing its entry.
     */
    'company_tables' => [
        'suppliers',
        'supplier_aliases',
        'products',
        'orders',
        'order_lines',
        'invoices',
        'invoice_lines',
        'payments',
        'cash_ledger',
        'properties',
        'units',
        'leases',
        'sales',
        'employees',
        'employment_contracts',
        'timesheets',
        'payroll',
        'payroll_deductions',
        'trainings',
    ],
    'document_views' => [
        'documents' => [
            'columns' => [
                'id',
                'path',
                'type',
                'title',
                'doc_number',
                'doc_date',
                'valid_from',
                'valid_to',
                'version',
                'is_draft',
                'languages',
                'supplier_id',
                'property_id',
                'employee_id',
                'ocr_confidence',
            ],
            'only' => ['status' => DocumentStatus::Ready],
        ],
        'doc_parties' => ['columns' => ['id', 'document_id', 'page', 'role', 'name', 'tax_number', 'is_uncertain']],
        'doc_lines' => [
            'columns' => [
                'id',
                'document_id',
                'page',
                'position',
                'description',
                'product_id',
                'unit',
                'quantity_ordered',
                'quantity',
                'unit_price',
                'amount',
                'is_uncertain',
            ],
        ],
        'doc_totals' => [
            'columns' => [
                'document_id',
                'page',
                'order_number',
                'delivery_note_number',
                'service_from',
                'service_to',
                'subtotal',
                'vat',
                'total',
                'is_uncertain',
            ],
        ],
    ],
];

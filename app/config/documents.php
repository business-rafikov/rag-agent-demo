<?php

declare(strict_types=1);

use App\Enums\DocumentType;

/** Folders of the dataset and the type of the documents in them. */
return [
    'folders' => [
        'invoices' => DocumentType::Invoice,
        'einvoices' => DocumentType::ElectronicInvoice,
        'delivery_notes' => DocumentType::DeliveryNote,
        'emails' => DocumentType::Email,
        'contracts' => DocumentType::Contract,
        'price_lists' => DocumentType::PriceList,
        'rules' => DocumentType::Rule,
        'laws' => DocumentType::Law,
    ],
];

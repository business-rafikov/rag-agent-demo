<?php

declare(strict_types=1);

/** Structure of the file formats based on XML: names of elements and attributes, and where to find them. */
return [
    // Word files (.docx). The paths are XPath queries.
    'word' => [
        'file' => 'word/document.xml',
        'prefix' => 'w',
        'namespace' => 'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
        'blocks' => '/w:document/w:body/*',
        // Names of the two kinds of blocks
        'paragraph' => 'p',
        'table' => 'tbl',
        'rows' => './w:tr',
        'cells' => './w:tc',
        'cell_paragraphs' => './/w:p',
        // Parts of a paragraph: text that is not deleted, tabs and line breaks
        'pieces' => './/w:t[not(ancestor::w:del)] | .//w:tab[ancestor::w:r] | .//w:br',
        // Parts without text of their own
        'replaced' => ['tab' => ' ', 'br' => "\n"],
    ],

    // Electronic invoices (.xml), written in small letters. Each supplier uses its own names, so each field lists all of them.
    'electronic_invoice' => [
        'root' => 'invoice',
        'language' => 'language',
        // "seller/name" is the name inside the element "seller"
        'fields' => [
            'number' => ['number', 'inv_no', 'id'],
            'date' => ['issuedate', 'inv_date', 'date'],
            'due' => ['duedate', 'due'],
            'order' => ['orderreference', 'po'],
            'note' => ['deliverynotereference', 'dn', 'delivery_note'],
            'service_from' => ['period_from', 'from', 'periodstart', 'start'],
            'service_to' => ['period_to', 'to', 'periodend', 'end'],
            'subtotal' => ['net', 'nettotal', 'subtotal', 'nettamount', 'netamount'],
            'vat' => ['vat', 'vat_10', 'tax', 'vatamount', 'taxamount'],
            'total' => ['total', 'gross', 'grandtotal', 'totalamount', 'payable'],
            'supplier' => ['supplier', 'seller/name', 's/name'],
            'supplier_tax' => ['supplier_tax_no', 'seller/taxnumber', 's/tax'],
            'customer' => ['customer', 'buyer/name', 'c/name'],
            'customer_tax' => ['customer_tax_no', 'buyer/taxnumber', 'c/tax'],
        ],
        'line' => [
            'description' => ['description', 'text', 'item'],
            'quantity' => ['quantity', 'qty', 'q'],
            'unit' => ['uom', 'u', 'unit'],
            'unit_price' => ['unitprice', 'price', 'p'],
            'amount' => ['amount', 'sum', 'a'],
        ],
        'unit_attribute' => 'unit',
        // Elements that contain one product line, or a supplier or customer
        'line_elements' => ['line', 'item', 'l'],
        'party_elements' => ['seller', 'buyer', 'supplier', 'customer'],
        // Some invoices name both parties "party" and tell them apart by an attribute.
        'party' => 'party',
        'party_role' => 'role',
    ],
];

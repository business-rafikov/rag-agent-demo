<?php

declare(strict_types=1);

/** Descriptions of the tools for the AI model. Kept apart from the code, because other models may need other words. */
return [
    'search_documents' =>
        'Searches all documents by meaning and by keyword, in all languages at once. Returns passages with their IDs. Use it for the content of contracts, laws, rules, e-mails, price lists, invoices and delivery notes. Codes such as "PO-2024-1234" are found exactly.',
    'get_document' =>
        'Opens a document found before and returns its passages in order. Use it to read a whole contract, law or e-mail.',
    'query_database' =>
        "Runs one read-only SQL query (MariaDB, SELECT only) on the company's records and on the values read from the documents. Use it for lists, totals, missing entries and comparisons. At most {rows} rows are returned, so aggregate or filter in SQL. Always select the id of a record that you want to cite.\n\nTables:\n{tables}\n\nNotes: Amounts are in {currency}. payments.reference corresponds to cash_ledger.payment_reference. A supplier can be recorded twice with the same tax_number. Wages are only in payroll, whose period looks like \"2025-06\"; a wage without paid_date was not paid. timesheets has one row per day. documents.id is a document ID for get_document; doc_lines and doc_totals contain what the documents say, while invoices and invoice_lines contain what was recorded. In contracts and price lists, doc_lines.unit_price is the agreed price. In delivery notes, quantity is the delivered quantity. documents.is_draft = 1 is an unsigned draft.",
    'compare_documents' =>
        'Compares an invoice with its order, delivery notes, the valid contract or price list and other invoices for the same delivery. Give the number of one invoice, such as "AB-2024-0001", or IDs of documents found before.',
    'calculate' =>
        'Calculates an arithmetic expression, for example "(22.53 - 21) * 40" or "round(sum(12.5, 3.75) * 1.1, 2)". Functions: sum, min, max, avg, abs, round.',
    'save_finding' =>
        'Stores a proposal for a finding, with its evidence. Only when the user asks to record it. The user approves or rejects it afterwards.',
];

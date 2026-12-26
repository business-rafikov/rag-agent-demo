<?php

declare(strict_types=1);

/** Descriptions of the tools for the AI model. Kept apart from the code, because other models may need other words. */
return [
    'search_documents' =>
        'Searches all documents by meaning and by keyword, in all languages at once. Returns passages with their IDs. Use it for the content of contracts, laws, rules, e-mails, price lists, invoices and delivery notes. Codes such as "PO-2024-1234" are found exactly.',
    'get_document' =>
        'Opens a document found before and returns its passages in order. Use it to read a whole contract, law or e-mail.',
    'query_database' =>
        "Runs one read-only SQL query (MariaDB, SELECT only) on the company's records and on the values read from the documents. Use it for lists, totals, missing entries and comparisons. At most {rows} rows are returned, so aggregate or filter in SQL. Always select the id of a record that you want to cite.\n\nTables:\n{tables}\n\nNotes: Amounts are in {currency}. These are all tables; there are no others. Names of people, buildings and suppliers can be written in another script, so if a name is not found, list the names and look for it. If a result is cut off at the row limit, narrow the query or count first; never present a part as everything. Do not use reserved words such as \"lines\" or \"rows\" as names.",
    'compare_documents' =>
        'Compares an invoice with its order, delivery notes, the valid contract or price list and other invoices for the same delivery. Give the number of one invoice, such as "AB-2024-0001", or IDs of documents found before.',
    'calculate' =>
        'Calculates an arithmetic expression, for example "(22.53 - 21) * 40" or "round(sum(12.5, 3.75) * 1.1, 2)". Functions: sum, min, max, avg, abs, round.',
    'save_finding' =>
        'Stores a proposal for a finding, with its evidence. Use it for each possible violation of your last answer, and only for those. Search the evidence again first. The user approves or rejects it afterwards.',
];

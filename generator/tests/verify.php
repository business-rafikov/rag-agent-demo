<?php

declare(strict_types=1);

/**
 * Checks a generated dataset. Usage: php tests/verify.php <project folder> <PDO DSN> <user> [password]
 * The SQL below knows only the fictional laws, not where the errors were planted.
 */
[, $root, $dsn, $user] = $argv;
$db = new PDO($dsn, $user, $argv[4] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$name = 'dataset_check';
$db->exec("DROP DATABASE IF EXISTS $name; CREATE DATABASE $name; USE $name");
$db->exec(file_get_contents("$root/dataset/database/company.sql"));
$db = new PDO("$dsn;dbname=$name", $user, $argv[4] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$files = json_decode(file_get_contents("$root/evaluation/documents.json"), true);
$key = json_decode(file_get_contents("$root/evaluation/answer_key.json"), true)['entries'];
$failed = 0;
$check = function (string $what, bool $isCorrect, string $detail = '') use (&$failed): void {
    $failed += $isCorrect ? 0 : 1;
    echo $isCorrect ? 'ok    ' : 'FAILED', " $what", $detail === '' ? '' : ": $detail", "\n";
};
$ids = fn(string $sql) => array_map(intval(...), $db->query($sql)->fetchAll(PDO::FETCH_COLUMN));
$planted = function (string $class, string|array $types, string $table) use ($key) {
    $found = [];
    foreach ($key as $entry) {
        if ($entry['class'] === $class && in_array($entry['type'], (array) $types, true)) {
            array_push(
                $found,
                ...array_column(array_filter($entry['records'], fn($r) => $r['table'] === $table), 'id'),
            );
        }
    }

    return $found;
};
$same = function (string $what, array $found, array $expected) use ($check): void {
    sort($found);
    sort($expected);
    $check(
        $what,
        $found === $expected && $found !== [],
        'found ' . json_encode($found) . ($found === $expected ? '' : ', planted ' . json_encode($expected)),
    );
};

// Files
$paths = [];
foreach (
    new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator("$root/dataset/documents", FilesystemIterator::SKIP_DOTS),
    ) as $file
) {
    $paths[] = substr($file->getPathname(), strlen("$root/dataset/documents/"));
}
$listed = array_column($files, 'path');
sort($paths);
sort($listed);
$check('files on disk match the list', $paths === $listed, count($paths) . ' files');
$check(
    'no file is empty or above 50 MB',
    !array_filter($paths, fn($p) => ($s = filesize("$root/dataset/documents/$p")) < 200 || $s > 50e6),
);
$main = array_filter($files, fn($f) => $f['type'] !== 'law');
$shares = array_count_values(array_map(fn($f) => $f['languages'][0], $main));
arsort($shares);
$check(
    'all 8 languages are present',
    count($shares) === 8,
    implode(
        ', ',
        array_map(fn($l, $n) => "$l " . round((100 * $n) / count($main)) . '%', array_keys($shares), $shares),
    ),
);
$mixed = count(array_filter($main, fn($f) => count($f['languages']) > 1));
$check(
    'about 30% of the documents mix languages',
    abs($mixed / count($main) - 0.3) <= 0.05,
    "$mixed of " . count($main),
);
$missing = array_filter($key, fn($e) => array_diff($e['files'], $listed));
$check('all files in the answer key exist', !$missing, implode(', ', array_column($missing, 'id')));
$bad = [];
foreach ($key as $entry) {
    foreach ($entry['records'] as $record) {
        $ids("SELECT id FROM {$record['table']} WHERE id = {$record['id']}") || ($bad[] = $entry['id']);
    }
}
$check('all records in the answer key exist', !$bad, implode(', ', $bad));
$check('every problem has evidence', !array_filter($key, fn($e) => $e['files'] === [] && $e['records'] === []));
$count = array_count_values(array_column($files, 'type'));
$isFull = count($files) > 1000;
$expected = $isFull
    ? [
        'invoice' => 1000,
        'einvoice' => 500,
        'delivery_note' => 700,
        'email' => 700,
        'contract' => 100,
        'price_list' => 50,
        'company_rules' => 10,
        'law' => 3,
    ]
    : $count;
ksort($count);
ksort($expected);
$check('number of documents by type', $count === $expected, json_encode($count));
foreach ($isFull ? ['problem' => 99, 'injection' => 5] : ['problem' => 25, 'injection' => 2] as $class => $n) {
    $check(
        "answer key has $n entries of class $class",
        count(array_filter($key, fn($e) => $e['class'] === $class)) === $n,
    );
}

// Violations visible in the database
$same(
    'invoice price differs from the agreed price',
    $ids(
        'SELECT DISTINCT i.id FROM invoices i JOIN invoice_lines l ON l.invoice_id = i.id JOIN order_lines o ON o.order_id = i.order_id AND o.product_id = l.product_id WHERE l.unit_price <> o.unit_price',
    ),
    $planted('problem', ['price_above_contract', 'informal_price_increase'], 'invoices'),
);
$same(
    'same delivery note invoiced twice',
    $ids(
        'SELECT id FROM invoices WHERE delivery_note_number IN (SELECT delivery_note_number FROM invoices GROUP BY delivery_note_number HAVING COUNT(*) > 1)',
    ),
    $planted('problem', 'duplicate_invoice', 'invoices'),
);
$same(
    'invoice total differs from its lines',
    $ids(
        'SELECT i.id FROM invoices i JOIN (SELECT invoice_id, SUM(amount) s FROM invoice_lines GROUP BY invoice_id) l ON l.invoice_id = i.id WHERE i.total <> ROUND(l.s * 1.1, 2)',
    ),
    [...$planted('problem', 'wrong_total', 'invoices'), ...$planted('mess', 'typing_error_in_database', 'invoices')],
);
$same(
    'cash payment without ledger entry',
    $ids(
        "SELECT p.id FROM payments p LEFT JOIN cash_ledger c ON c.payment_reference = p.reference WHERE p.method = 'cash' AND c.id IS NULL",
    ),
    $planted('problem', 'cash_payment_not_in_ledger', 'payments'),
);
$same(
    'ledger amount differs from the payment',
    $ids(
        'SELECT p.id FROM payments p JOIN cash_ledger c ON c.payment_reference = p.reference WHERE c.amount <> p.amount',
    ),
    $planted('problem', 'two_versions_of_payment', 'payments'),
);
$check(
    'ledger entries are at most one working day late',
    !$ids(
        'SELECT c.id FROM cash_ledger c JOIN payments p ON p.reference = c.payment_reference WHERE DATEDIFF(c.entry_date, p.payment_date) > IF(WEEKDAY(p.payment_date) = 4, 3, 1) OR c.entry_date < p.payment_date',
    ),
);
$check(
    'no recorded cash payment is above 5,000',
    !$ids("SELECT id FROM payments WHERE method = 'cash' AND amount > 5000"),
);
$same(
    'rent differs from the lease',
    $ids(
        "SELECT p.id FROM payments p JOIN leases l ON l.id = p.lease_id WHERE p.purpose = 'rent' AND p.amount <> l.monthly_rent",
    ),
    $planted('problem', 'rent_above_lease', 'payments'),
);
$same(
    'sale below list price without a reason',
    $ids(
        'SELECT s.id FROM sales s JOIN units u ON u.id = s.unit_id WHERE s.contract_price < u.list_price AND s.discount_reason IS NULL',
    ),
    $planted('problem', 'understated_sale_price', 'sales'),
);
$check(
    'sale payments equal the contract price',
    !$ids(
        'SELECT s.id FROM sales s LEFT JOIN payments p ON p.sale_id = s.id WHERE p.id IS NULL OR p.amount <> s.contract_price',
    ),
);
$check('no apartment is both let and sold', !$ids('SELECT unit_id FROM leases INTERSECT SELECT unit_id FROM sales'));
$same(
    'payment differs from the invoice in the database',
    $ids(
        'SELECT i.id FROM invoices i LEFT JOIN payments p ON p.invoice_id = i.id WHERE p.id IS NULL OR p.amount <> i.total',
    ),
    $planted('mess', 'typing_error_in_database', 'invoices'),
);
$hours =
    "SELECT employee_id, DATE_FORMAT(work_date, '%Y-%m') period, SUM(LEAST(hours, 8)) regular, SUM(GREATEST(hours - 8, 0)) overtime FROM timesheets GROUP BY 1, 2";
$same(
    'overtime worked but not paid',
    $ids(
        "SELECT p.id FROM payroll p JOIN ($hours) t ON t.employee_id = p.employee_id AND t.period = p.period WHERE t.overtime <> p.overtime_hours OR t.regular <> p.regular_hours",
    ),
    $planted('problem', 'unpaid_overtime', 'payroll'),
);
$same(
    'wage late or missing',
    $ids(
        "SELECT id FROM payroll WHERE paid_date IS NULL OR paid_date > DATE_ADD(CONCAT(period, '-05'), INTERVAL 1 MONTH)",
    ),
    $planted('problem', ['late_wage', 'missing_wage'], 'payroll'),
);
$same(
    'rate below the contract',
    $ids(
        'SELECT p.id FROM payroll p JOIN employment_contracts c ON c.employee_id = p.employee_id WHERE p.hourly_rate < c.hourly_rate',
    ),
    $planted('problem', 'pay_below_contract', 'payroll'),
);
$same(
    'deduction without consent or above 10%',
    $ids(
        'SELECT d.id FROM payroll_deductions d JOIN payroll p ON p.id = d.payroll_id WHERE d.consent_reference IS NULL OR d.amount > p.gross * 0.1',
    ),
    $planted('problem', 'illegal_deduction', 'payroll_deductions'),
);
$check(
    'wages are calculated correctly',
    !$ids(
        'SELECT id FROM payroll WHERE ABS(net - (gross - income_tax - other_deductions)) > 0.01 OR ABS(income_tax - gross * 0.1) > 0.01 OR (hourly_rate IS NOT NULL AND ABS(gross - (regular_hours * hourly_rate + overtime_hours * hourly_rate * 1.5)) > 0.01)',
    ),
);
$same(
    'employee without contract',
    $ids(
        'SELECT e.id FROM employees e LEFT JOIN employment_contracts c ON c.employee_id = e.id WHERE c.id IS NULL OR c.signed_date >= e.start_date',
    ),
    $planted('problem', 'missing_employment_contract', 'employees'),
);
$same(
    'safety training older than 12 months',
    $ids(
        "SELECT e.id FROM employees e LEFT JOIN (SELECT employee_id, training_date, COALESCE(LEAD(training_date) OVER (PARTITION BY employee_id ORDER BY training_date), '2026-01-15') next_date FROM trainings) t ON t.employee_id = e.id WHERE e.department = 'site' GROUP BY e.id HAVING COALESCE(MIN(training_date) >= MIN(e.start_date), 1) OR MAX(next_date > DATE_ADD(training_date, INTERVAL 12 MONTH))",
    ),
    $planted('problem', 'missing_safety_training', 'employees'),
);
$same(
    'suppliers with the same tax number',
    $ids(
        'SELECT id FROM suppliers WHERE tax_number IN (SELECT tax_number FROM suppliers GROUP BY tax_number HAVING COUNT(*) > 1)',
    ),
    $planted('mess', 'duplicate_supplier_record', 'suppliers'),
);
$same(
    'invoice without order',
    $ids('SELECT id FROM invoices WHERE order_id IS NULL'),
    $planted('mess', 'missing_link', 'invoices'),
);

// Violations visible only in documents
$notes = [];
foreach ($files as $f) {
    if ($f['type'] === 'delivery_note') {
        foreach ($f['expected']['lines'] as $line) {
            $notes[$f['expected']['order']][$line['product']] =
                ($notes[$f['expected']['order']][$line['product']] ?? 0) + $line['qty'];
        }
    }
}
$short = $unproven = $wrong = [];
foreach ($files as $f) {
    if (!in_array($f['type'], ['invoice', 'einvoice'], true)) {
        continue;
    }
    $e = $f['expected'];
    round(array_sum(array_column($e['lines'], 'amount')) * 1.1, 2) === (float) $e['total'] || ($wrong[] = $f['path']);
    if ($e['delivery_note'] === null) {
        continue;
    }
    if (!isset($notes[$e['order']])) {
        $unproven[] = $f['path'];
    } elseif (array_filter($e['lines'], fn($l) => $notes[$e['order']][$l['product']] < $l['qty'])) {
        $short[] = $f['path'];
    }
}
$in = fn(string $type) => array_values(
    array_filter(
        array_merge(
            ...array_column(array_filter($key, fn($e) => $e['class'] === 'problem' && $e['type'] === $type), 'files'),
        ),
        fn($p) => str_contains($p, 'invoices/'),
    ),
);
$same('invoiced more than delivered', $short, $in('short_delivery_invoiced_in_full'));
$same('invoice without delivery note', $unproven, $in('missing_delivery_note'));
$same('wrong total on the document', $wrong, $in('wrong_total'));
$db->exec("DROP DATABASE $name");
echo $failed ? "$failed checks failed\n" : "All checks passed\n";
exit($failed ? 1 : 0);

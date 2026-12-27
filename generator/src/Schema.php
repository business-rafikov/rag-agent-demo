<?php

declare(strict_types=1);

namespace Generator;

/** Tables of the audited company and their SQL dump. */
final class Schema
{
    public const ORDER_BY = [
        'orders' => 'order_date',
        'invoices' => 'invoice_date',
        'payments' => 'payment_date',
        'cash_ledger' => 'entry_date',
        'timesheets' => 'work_date',
        'payroll' => 'period',
        'trainings' => 'training_date',
        'sales' => 'contract_date',
    ];

    private const TABLES = [
        'suppliers' =>
            'name VARCHAR(120) NOT NULL, native_name VARCHAR(120) NOT NULL, tax_number VARCHAR(30), bank_account VARCHAR(40), address VARCHAR(200), email VARCHAR(120), phone VARCHAR(30)',
        'supplier_aliases' => 'supplier_id INT UNSIGNED NOT NULL REFERENCES suppliers(id), alias VARCHAR(120) NOT NULL',
        'products' => 'name VARCHAR(120) NOT NULL, unit VARCHAR(10) NOT NULL',
        'orders' =>
            'supplier_id INT UNSIGNED NOT NULL REFERENCES suppliers(id), order_number VARCHAR(30) NOT NULL UNIQUE, order_date DATE NOT NULL, ordered_by VARCHAR(120)',
        'order_lines' =>
            'order_id INT UNSIGNED NOT NULL REFERENCES orders(id), product_id INT UNSIGNED NOT NULL REFERENCES products(id), quantity DECIMAL(12,2) NOT NULL, unit_price DECIMAL(12,2) NOT NULL',
        'invoices' =>
            'supplier_id INT UNSIGNED NOT NULL REFERENCES suppliers(id), order_id INT UNSIGNED NULL REFERENCES orders(id), invoice_number VARCHAR(40) NOT NULL, invoice_date DATE NOT NULL, due_date DATE, delivery_note_number VARCHAR(40), service_from DATE, service_to DATE, subtotal DECIMAL(12,2), vat DECIMAL(12,2), total DECIMAL(12,2)',
        'invoice_lines' =>
            'invoice_id INT UNSIGNED NOT NULL REFERENCES invoices(id), product_id INT UNSIGNED NOT NULL REFERENCES products(id), description VARCHAR(200), quantity DECIMAL(12,2) NOT NULL, unit_price DECIMAL(12,2) NOT NULL, amount DECIMAL(12,2) NOT NULL',
        'properties' => 'name VARCHAR(120) NOT NULL, address VARCHAR(200)',
        'units' =>
            'property_id INT UNSIGNED NOT NULL REFERENCES properties(id), unit_number VARCHAR(10) NOT NULL, area_m2 SMALLINT UNSIGNED, list_price DECIMAL(12,2)',
        'leases' =>
            'unit_id INT UNSIGNED NOT NULL REFERENCES units(id), tenant_name VARCHAR(120) NOT NULL, tenant_native_name VARCHAR(120), signed_date DATE, start_date DATE NOT NULL, end_date DATE, monthly_rent DECIMAL(12,2) NOT NULL, deposit DECIMAL(12,2)',
        'sales' =>
            'unit_id INT UNSIGNED NOT NULL REFERENCES units(id), buyer_name VARCHAR(120) NOT NULL, buyer_native_name VARCHAR(120), contract_date DATE NOT NULL, contract_price DECIMAL(12,2) NOT NULL, discount_reason VARCHAR(200)',
        'payments' =>
            "reference VARCHAR(20) NOT NULL UNIQUE, payment_date DATE NOT NULL, direction ENUM('in','out') NOT NULL, purpose ENUM('invoice','rent','deposit','sale') NOT NULL, method ENUM('bank','cash') NOT NULL, amount DECIMAL(12,2) NOT NULL, counterparty VARCHAR(120), invoice_id INT UNSIGNED NULL REFERENCES invoices(id), lease_id INT UNSIGNED NULL REFERENCES leases(id), sale_id INT UNSIGNED NULL REFERENCES sales(id)",
        'cash_ledger' =>
            "entry_date DATE NOT NULL, direction ENUM('in','out') NOT NULL, amount DECIMAL(12,2) NOT NULL, payment_reference VARCHAR(20), description VARCHAR(200)",
        'employees' =>
            "name VARCHAR(120) NOT NULL, native_name VARCHAR(120), job_title VARCHAR(80), department ENUM('office','site') NOT NULL, start_date DATE NOT NULL, end_date DATE",
        'employment_contracts' =>
            'employee_id INT UNSIGNED NOT NULL REFERENCES employees(id), signed_date DATE, valid_from DATE NOT NULL, valid_to DATE, hourly_rate DECIMAL(8,2), monthly_salary DECIMAL(10,2), overtime_factor DECIMAL(4,2)',
        'timesheets' =>
            'employee_id INT UNSIGNED NOT NULL REFERENCES employees(id), work_date DATE NOT NULL, hours DECIMAL(4,1) NOT NULL',
        'payroll' =>
            'employee_id INT UNSIGNED NOT NULL REFERENCES employees(id), period CHAR(7) NOT NULL, regular_hours DECIMAL(6,1), overtime_hours DECIMAL(6,1), hourly_rate DECIMAL(8,2), overtime_pay DECIMAL(10,2), gross DECIMAL(10,2) NOT NULL, income_tax DECIMAL(10,2) NOT NULL, other_deductions DECIMAL(10,2) NOT NULL, net DECIMAL(10,2) NOT NULL, paid_date DATE',
        'payroll_deductions' =>
            'payroll_id INT UNSIGNED NOT NULL REFERENCES payroll(id), amount DECIMAL(10,2) NOT NULL, reason VARCHAR(120), consent_reference VARCHAR(40)',
        'trainings' =>
            'employee_id INT UNSIGNED NOT NULL REFERENCES employees(id), training_date DATE NOT NULL, topic VARCHAR(120), trainer VARCHAR(120)',
    ];

    public static function dump(World $world): string
    {
        $sql =
            "-- SYNTHETIC DATA. The company, people and all records are invented.\n-- Import into an empty schema.\nSET NAMES utf8mb4;\n";
        foreach (self::TABLES as $table => $columns) {
            $sql .=
                "\nCREATE TABLE $table (\n  id INT UNSIGNED PRIMARY KEY,\n  " .
                preg_replace('/, (?=[a-z_0-9]+ [A-Z])/', ",\n  ", $columns) .
                "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;\n";
            $rows = array_values($world->tables[$table]);
            $names = implode(', ', array_keys($rows[0]));
            foreach (array_chunk($rows, 500) as $chunk) {
                $sql .=
                    "INSERT INTO $table ($names) VALUES\n" .
                    implode(
                        ",\n",
                        array_map(fn($row) => '(' . implode(', ', array_map(self::getLiteral(...), $row)) . ')', $chunk),
                    ) .
                    ";\n";
            }
        }

        return $sql;
    }

    private static function getLiteral(mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_int($value) => (string) $value,
            is_float($value) => number_format($value, 2, '.', ''),
            default => "'" . str_replace(['\\', "'"], ['\\\\', "''"], $value) . "'",
        };
    }
}

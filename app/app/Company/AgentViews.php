<?php

namespace App\Company;

use Illuminate\Support\Facades\DB;

/** The only tables that SQL written by the AI model can read: views in the schema "agent". */
final class AgentViews
{
    public const COMPANY = [
        'suppliers', 'supplier_aliases', 'products', 'orders', 'order_lines', 'invoices', 'invoice_lines', 'payments', 'cash_ledger',
        'properties', 'units', 'leases', 'sales', 'employees', 'employment_contracts', 'timesheets', 'payroll', 'payroll_deductions', 'trainings',
    ];

    private const DOCUMENTS = [
        'documents' => 'SELECT id, path, type, title, doc_number, doc_date, valid_from, valid_to, version, is_draft, languages, supplier_id, property_id, employee_id, ocr_confidence FROM docs.documents WHERE status = "ready"',
        'doc_parties' => 'SELECT id, document_id, page, role, name, tax_number, uncertain FROM docs.doc_parties',
        'doc_lines' => 'SELECT id, document_id, page, position, description, product_id, unit, quantity_ordered, quantity, unit_price, amount, uncertain FROM docs.doc_lines',
        'doc_totals' => 'SELECT document_id, page, order_number, delivery_note_number, service_from, service_to, subtotal, vat, total, uncertain FROM docs.doc_totals',
    ];

    public static function names(): array
    {
        return [...self::COMPANY, ...array_keys(self::DOCUMENTS)];
    }

    public static function create(): void
    {
        foreach (self::COMPANY as $table) {
            DB::unprepared("CREATE OR REPLACE SQL SECURITY DEFINER VIEW agent.$table AS SELECT * FROM company.$table");
        }
        foreach (self::DOCUMENTS as $name => $sql) {
            DB::unprepared("CREATE OR REPLACE SQL SECURITY DEFINER VIEW agent.$name AS $sql");
        }
    }

    /** Tables with their columns, as shown to the model. */
    public static function description(): string
    {
        return cache()->remember('agent-views', 300, function () {
            $columns = DB::connection('agent')->table('information_schema.columns')->where('table_schema', 'agent')
                ->orderBy('table_name')->orderBy('ordinal_position')->get(['table_name as t', 'column_name as c', 'column_type as y']);

            return $columns->groupBy('t')->map(fn ($rows, $table) => $table.'('.$rows->map(fn ($r) => $r->c.(str_starts_with($r->y, 'enum') ? ' '.$r->y : ''))->implode(', ').')')->implode("\n");
        });
    }
}

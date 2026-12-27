<?php

declare(strict_types=1);

namespace App\Company;

use Illuminate\Support\Facades\DB;

/** The only tables that SQL written by the AI model can read: views in the schema "agent". Which ones: config/agent.php. */
final class AgentViews
{
    /** Name of the stored description */
    private const string CACHE = 'agent-views';

    /** @return list<string> */
    public static function getNames(): array
    {
        return [...config('agent.company_tables'), ...array_keys(config('agent.document_views'))];
    }

    /** Whether a record of this view can be a source. It needs a number of its own. */
    public static function isCitable(string $name): bool
    {
        return in_array($name, self::getNames(), true)
            && in_array('id', config('agent.document_views')[$name]['columns'] ?? ['id'], true);
    }

    public static function create(): void
    {
        $queries = [];
        foreach (config('agent.company_tables') as $name) {
            $queries[$name] = DB::table("company.$name");
        }
        foreach (config('agent.document_views') as $name => $view) {
            $queries[$name] = DB::table("docs.$name")
                ->select($view['columns'])
                ->where($view['only'] ?? []);
        }
        foreach ($queries as $name => $query) {
            // Laravel has no method to create a view.
            DB::unprepared("CREATE OR REPLACE SQL SECURITY DEFINER VIEW agent.$name AS " . $query->toRawSql());
        }
        // The columns can have changed.
        cache()->forget(self::CACHE);
    }

    /** Tables with their columns and meaning, as shown to the model. The meaning: resources/prompts/tables.php. */
    public static function getDescription(): string
    {
        return cache()->remember(self::CACHE, config('storage.database.agent_views_seconds'), function () {
            $columns = DB::connection('agent')
                ->table('information_schema.columns')
                ->where('table_schema', 'agent')
                ->orderBy('table_name')
                ->orderBy('ordinal_position')
                ->get(['table_name as t', 'column_name as c', 'column_type as y']);

            $tables = $columns->groupBy('t');

            // In the order of the explanations, which keeps related tables together.
            return collect(require resource_path('prompts/tables.php'))
                ->intersectByKeys($tables)
                ->map(
                    fn($meaning, $table) => $table .
                        '(' .
                        $tables[$table]
                            ->map(fn($r) => $r->c . (str_starts_with($r->y, 'enum') ? ' ' . $r->y : ''))
                            ->implode(', ') .
                        '): ' .
                        $meaning,
                )
                ->implode("\n");
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Tools;

use App\Ai\ToolError;
use App\Ai\ToolResult;
use App\Company\AgentViews;
use App\Enums\StepKind;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

/**
 * Runs SQL written by the AI model. The real protection is the database account "agent": it can only read the views in the
 * schema "agent". The checks here add limits and clear error messages.
 */
class QueryDatabase extends BaseTool
{
    protected function getKind(): StepKind
    {
        return StepKind::QueryDatabase;
    }

    public function description(): string
    {
        return strtr(parent::description(), [
            '{tables}' => AgentViews::getDescription(),
            '{rows}' => (string) config('demo.limits.sql_rows'),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['sql' => $schema->string()->description('One SELECT statement')->required()];
    }

    protected function getRules(): array
    {
        return ['sql' => 'required|string|max:' . config('demo.tools.sql_chars')];
    }

    protected function run(array $input): ToolResult
    {
        $sql = self::check($input['sql']);
        $limit = config('demo.limits.sql_rows');
        $seconds = config('demo.limits.sql_seconds');
        $pdo = DB::connection('agent')->getPdo();
        // Real prepared statements accept one statement only. Without buffering, rows beyond the limit are never loaded.
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $rows = [];
        $more = false;
        try {
            $pdo->exec("SET SESSION max_statement_time = $seconds, SESSION sql_select_limit = " . ($limit + 1));
            $pdo->exec('SET SESSION TRANSACTION READ ONLY');
            $statement = $pdo->prepare($sql);
            $statement->execute();
            while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                if (count($rows) === $limit) {
                    $more = true;
                    break;
                }
                $rows[] = array_map(
                    fn($v) => is_string($v) ? mb_substr($v, 0, config('demo.tools.sql_value_chars')) : $v,
                    $row,
                );
            }
            $statement->closeCursor();
        } catch (PDOException $e) {
            $message = str_contains($e->getMessage(), 'max_statement_time')
                ? "The query took longer than $seconds seconds."
                : $e->errorInfo[2] ?? 'The query failed.';
            if (str_contains($message, 'Unknown column')) {
                preg_match_all('/\b(?:from|join)\s+`?([a-z_]+)/i', $sql, $used);
                $message .=
                    '. The columns are: ' .
                    implode(
                        '; ',
                        array_filter(
                            explode("\n", AgentViews::getDescription()),
                            fn($t) => in_array(strstr($t, '(', true), $used[1], true),
                        ),
                    );
            }
            throw new ToolError(mb_substr($message, 0, config('demo.tools.sql_error_chars')));
        } finally {
            // The limits belong to this query only. On an open connection they would also cut the list of tables.
            DB::purge('agent');
        }
        $documents = [];
        preg_match_all('/\b(?:from|join)\s+`?(?:agent`?\.`?)?([a-z_]+)/i', $sql, $tables);
        foreach (array_intersect(array_map(strtolower(...), $tables[1]), AgentViews::getNames()) as $table) {
            $this->run->tables[$table] = true;
        }
        foreach ($rows as $row) {
            isset($row['document_id']) && ($documents[] = (int) $row['document_id']);
        }

        return new ToolResult(
            ['rows' => $rows, 'row_count' => count($rows)] +
                ($more ? ['more' => "Only the first $limit rows are shown."] : []),
            count($rows) .
                ($more ? ' or more' : '') .
                ' rows from ' .
                (implode(', ', array_unique($tables[1])) ?: 'the database'),
            array_values(array_unique($documents)),
            'rows',
        );
    }

    /** Returns the statement if it is one SELECT. */
    public static function check(string $sql): string
    {
        $sql = rtrim(trim($sql), "; \n\r\t");
        // Text in quotes is left out of the checks.
        $code = preg_replace("/'(?:[^'\\\\]|\\\\.|'')*'|\"(?:[^\"\\\\]|\\\\.|\"\")*\"/s", "''", $sql);
        if (!preg_match('/^\(?\s*(select|with)\b/i', $code)) {
            throw new ToolError('Only SELECT statements are allowed.');
        }
        if (str_contains($code, ';')) {
            throw new ToolError('Only one statement at a time is allowed.');
        }
        if (preg_match('#/\*|--\s|\#|@@#', $code)) {
            throw new ToolError('Comments and server variables are not allowed.');
        }
        if (
            preg_match(
                '/\b(into\s+(outfile|dumpfile|@)|for\s+update|lock\s+in|procedure|sleep|benchmark|load_file|get_lock|release_lock|information_schema|performance_schema|mysql)\b/i',
                $code,
                $m,
            )
        ) {
            throw new ToolError("\"$m[1]\" is not allowed.");
        }

        return $sql;
    }
}

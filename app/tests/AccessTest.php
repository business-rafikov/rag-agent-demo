<?php

declare(strict_types=1);

namespace Tests;

use App\Ai\ToolError;
use App\Company\AgentViews;
use App\Tools\QueryDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;

class AccessTest extends TestCase
{
    public function test_nothing_is_available_without_a_login(): void
    {
        $this->getJson('/api/state')
            ->assertOk()
            ->assertExactJson(['user' => null]);
        foreach (
            ['options', 'conversations', 'documents', 'documents/1/file', 'findings', 'citations/1', 'admin/runs'] as $path
        ) {
            $this->getJson("/api/$path")->assertUnauthorized();
        }
        $this->postJson('/api/ask', ['question' => 'Hello?'])->assertUnauthorized();
    }

    public function test_login(): void
    {
        $user = $this->user();
        $this->postJson('/api/login', ['name' => $user->name, 'password' => 'wrong'])->assertStatus(422);
        $this->postJson('/api/login', ['name' => $user->name, 'password' => 'secret-password'])->assertOk();
        $this->getJson('/api/state')->assertJsonPath('user.name', $user->name)->assertJsonCount(10, 'examples');
        $this->getJson('/api/admin/overview')->assertForbidden();
        $this->postJson('/api/logout')->assertOk();
    }

    public function test_the_answer_key_and_the_generator_are_not_in_the_container(): void
    {
        foreach (
            [
                '/evaluation',
                '/generator',
                '/srv/evaluation',
                '/srv/generator',
                '/srv/app/evaluation',
                '/srv/app/generator',
                '/dataset/evaluation',
            ] as $path
        ) {
            $this->assertFileDoesNotExist($path);
        }
        exec(
            'find / -xdev \( -name "answer_key*" -o -name "search_questions.json" \) -not -path "/proc/*" 2>/dev/null; find /dataset -name "answer_key*"',
            $found,
        );
        $this->assertSame([], $found);
    }

    #[DataProvider('forbidden')]
    public function test_forbidden_sql(string $sql): void
    {
        $this->expectException(ToolError::class);
        QueryDatabase::check($sql);
    }

    public static function forbidden(): array
    {
        return array_map(fn($s) => [$s], [
            'DELETE FROM payments',
            'UPDATE payments SET amount = 0',
            'SELECT 1; DROP TABLE payments',
            'SELECT * FROM payments INTO OUTFILE "/tmp/x"',
            'SELECT SLEEP(100)',
            'SELECT @@version',
            'SELECT * FROM information_schema.tables',
            'SELECT /*! 1 */ 1',
            "SELECT 1 -- '\n; DELETE",
            'SHOW TABLES',
            'CALL x()',
            'SET @a = 1',
            'SELECT * FROM payments FOR UPDATE',
            'SELECT LOAD_FILE("/etc/passwd")',
            '',
        ]);
    }

    public function test_allowed_sql(): void
    {
        foreach (
            [
                "SELECT * FROM payments WHERE counterparty = 'a; -- b'",
                'WITH x AS (SELECT 1 AS a) SELECT * FROM x;',
                '(SELECT 1) UNION (SELECT 2)',
            ] as $sql
        ) {
            $this->assertSame(rtrim($sql, ';'), QueryDatabase::check($sql));
        }
    }

    /** Even if the check of the SQL text failed, the account could do nothing else. */
    public function test_the_database_account_of_the_agent_can_only_read_the_views(): void
    {
        $agent = DB::connection('agent');
        foreach (AgentViews::names() as $view) {
            $agent->select("SELECT * FROM $view LIMIT 1");
        }
        foreach (
            [
                'SELECT * FROM app.users',
                'SELECT * FROM docs.pages',
                'SELECT * FROM company.payments',
                'DELETE FROM payments',
                'UPDATE agent.payments SET amount = 0',
                'CREATE TABLE agent.x (a INT)',
                'SELECT * FROM mysql.user',
            ] as $sql
        ) {
            try {
                $agent->statement($sql);
                $this->fail("Allowed: $sql");
            } catch (QueryException $e) {
                $this->assertMatchesRegularExpression('/denied|not updatable/i', $e->getMessage());
            }
        }
    }

    public function test_the_account_of_the_web_application_cannot_change_documents_or_records(): void
    {
        $config = config('database.connections.app');
        $app = new PDO("mysql:host={$config['host']};dbname=app", 'app', getenv('TEST_APP_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $app->query('SELECT COUNT(*) FROM docs.documents');
        foreach (
            [
                'DELETE FROM docs.documents WHERE id = 0',
                'UPDATE company.payments SET amount = 0 WHERE id = 0',
                'DROP TABLE app.users',
            ] as $sql
        ) {
            try {
                $app->exec($sql);
                $this->fail("Allowed: $sql");
            } catch (PDOException $e) {
                $this->assertStringContainsString('denied', $e->getMessage());
            }
        }
    }

    public function test_files_are_served_only_from_the_dataset(): void
    {
        $this->actingAs($this->user());
        $this->get('/api/documents/' . $this->document('contracts/contract_hanlan.pdf') . '/file')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $disposition = $this->get('/api/documents/' . $this->document('emails/2025-05-19_1.eml') . '/file')
            ->assertOk()
            ->headers->get('Content-Disposition');
        $this->assertStringStartsWith('attachment', $disposition);
        DB::table('docs.documents')
            ->where('id', $id = $this->document('contracts/contract_hanlan.pdf'))
            ->update(['path' => '../database/company.sql']);
        $this->get("/api/documents/$id/file")->assertNotFound();
    }

    public function test_there_is_no_route_for_imports_or_tests(): void
    {
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            $this->assertDoesNotMatchRegularExpression('/import|embed|prepare|test/i', $route->uri());
        }
    }
}

<?php

declare(strict_types=1);

namespace Tests;

use App\Ai\ToolError;
use App\Company\AgentViews;
use App\Enums\AnswerStatus;
use App\Models\User;
use App\Tools\QueryDatabase;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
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
        $user = $this->createUser();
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

    #[DataProvider('getForbidden')]
    public function test_forbidden_sql(string $sql): void
    {
        $this->expectException(ToolError::class);
        QueryDatabase::check($sql);
    }

    public static function getForbidden(): array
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
        foreach (AgentViews::getNames() as $view) {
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
        $this->actingAs($this->createUser());
        $this->get('/api/documents/' . $this->findDocument('contracts/contract_hanlan.pdf') . '/file')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $disposition = $this->get('/api/documents/' . $this->findDocument('emails/2025-05-19_1.eml') . '/file')
            ->assertOk()
            ->headers->get('Content-Disposition');
        $this->assertStringStartsWith('attachment', $disposition);
        DB::table('docs.documents')
            ->where('id', $id = $this->findDocument('contracts/contract_hanlan.pdf'))
            ->update(['path' => '../database/company.sql']);
        $this->get("/api/documents/$id/file")->assertNotFound();
    }

    public function test_there_is_no_route_for_imports_or_tests(): void
    {
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            $this->assertDoesNotMatchRegularExpression('/import|embed|prepare|test/i', $route->uri());
        }
    }

    public function test_a_new_password_ends_sessions_and_keeps_the_rights(): void
    {
        $user = $this->createUser(isAdmin: true);
        DB::table('sessions')->insert(['id' => 'old', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->artisan('demo:user', ['name' => $user->name, '--password' => 'another-password'])->assertSuccessful();
        $this->assertDatabaseMissing('sessions', ['id' => 'old']);
        $this->assertTrue($user->refresh()->is_admin);
        $this->artisan('demo:user', ['name' => 'new-' . $user->name])->assertSuccessful();
        $this->assertDatabaseHas('users', ['name' => 'new-' . $user->name, 'is_admin' => 0]);
    }

    public function test_the_rights_of_an_administrator_cannot_be_set_by_a_request(): void
    {
        $this->expectException(MassAssignmentException::class);
        Model::preventSilentlyDiscardingAttributes();
        try {
            new User(['name' => 'x', 'is_admin' => true]);
        } finally {
            Model::preventSilentlyDiscardingAttributes(false);
        }
    }

    public function test_wrong_filters_are_refused(): void
    {
        $this->actingAs($this->createUser());
        foreach (
            [
                ['types' => ['secret']],
                ['types' => 'invoice'],
                ['date_from' => 'yesterday'],
                ['language' => 'xx'],
                ['supplier_id' => 'x'],
                ['other' => 1],
            ] as $filters
        ) {
            $this->postJson('/api/ask', ['question' => 'Hello?', 'filters' => $filters])->assertUnprocessable();
        }
    }

    public function test_a_conversation_is_not_deleted_while_it_is_answered(): void
    {
        $user = $this->createUser();
        $id = $this->ask($user, 'Hello?')['start'][0]['conversation_id'];
        $runs = DB::table('agent_runs')->where('conversation_id', $id);
        $status = $runs->value('status');
        $runs->update(['status' => AnswerStatus::Running]);
        $this->deleteJson("/api/conversations/$id")->assertConflict();
        $runs->update(['status' => $status]);
        $this->deleteJson("/api/conversations/$id")->assertOk();
    }

    public function test_strange_addresses_do_not_cause_errors(): void
    {
        $this->actingAs($this->createUser());
        $this->getJson('/api/documents?name[]=x&types[][]=b&language[]=en&supplier_id[]=1&date_from[]=x')->assertOk();
        $this->getJson('/api/documents?page=99999999999999999999')->assertOk();
        $this->getJson('/api/documents/99999999999999999999')->assertNotFound();
    }

    public function test_the_same_decision_can_be_saved_twice(): void
    {
        $user = $this->createUser();
        $id = DB::table('findings')->insertGetId([
            'user_id' => $user->id,
            'title' => 'x',
            'type' => 'cash',
            'explanation' => 'x',
        ]);
        $this->actingAs($user)->freezeTime();
        foreach ([1, 2] as $time) {
            $this->patchJson("/api/findings/$id", ['comment' => 'same'])->assertOk();
        }
        $this->actingAs($this->createUser())->patchJson("/api/findings/$id", ['comment' => 'other'])->assertNotFound();
    }
}

<?php

declare(strict_types=1);

namespace Tests;

use App\Ai\Connector;
use App\Company\AgentViews;
use App\Enums\FormLabel;
use App\Enums\ProductTableColumn;
use App\Languages\Keywords\KeywordSearch;
use App\Languages\Keywords\KeywordSearches;
use App\Languages\Keywords\SpacelessPieces;
use App\Languages\Language;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;
use Tests\Rules\BooleanNames;

/** Lists exist once: in app/Enums or in a file of config/. */
class ConfigurationTest extends TestCase
{
    public function test_every_language_is_complete(): void
    {
        $installed = explode("\n", Process::fromShellCommandline('tesseract --list-langs')->mustRun()->getOutput());
        $files = array_map(fn($file) => basename($file, '.php'), glob(config_path('languages/*.php')));
        $this->assertEqualsCanonicalizing($files, Language::getCodes());
        foreach (config('languages') as $code => $language) {
            $this->assertContains($language['ocr'], $installed, "Text recognition for $code");
            $this->assertNotFalse(preg_match("/{$language['text_for_ai']['names']}/iu", 'a'));
            $this->assertNotFalse(preg_match("/{$language['text_for_ai']['orders']}/iu", 'a'));
            $this->assertSame(0, preg_match("/^(?:{$language['currency']})$/iu", ''), "Currency for $code");
            $this->assertContains($language['direction'], ['ltr', 'rtl']);
            $this->assertNotFalse(
                $language['script'] ? preg_match("/\\p{{$language['script']}}/u", 'a') : isset($language['words']),
            );
            // The answer must stay in the language of the conversation.
            $this->assertSame($code, Language::detectOfQuestion($language['messages']['record']));
            $this->assertNotEmpty($language['messages']['not_found']);
            $this->assertNotEmpty($language['messages']['refused']);
            $this->assertNotEmpty($language['messages']['unrelated']);
            foreach ($language['digits'] ?? [] as $digits) {
                $this->assertSame(10, mb_strlen($digits));
            }
            $this->assertTrue(is_subclass_of($language['keywords'], KeywordSearch::class));
            if ($language['keywords'] === SpacelessPieces::class) {
                $this->assertNotFalse(preg_match($language['piece'], 'a'));
                $this->assertGreaterThan(0, $language['piece_length']);
            }
        }
        $columns = app(KeywordSearches::class)->getColumns('ደረሰኝ цена');
        $this->assertEqualsCanonicalizing(['amharic_exact', 'amharic_loose', 'stems'], array_keys($columns));
        $this->assertTrue(Schema::hasColumns('docs.search_text', array_keys($columns)));
    }

    public function test_a_language_needs_only_an_entry_in_the_configuration(): void
    {
        config([
            'languages.th' => [
                'name' => 'Thai',
                'direction' => 'ltr',
                'script' => 'Thai',
                'keywords' => SpacelessPieces::class,
                'ocr' => 'tha',
                'piece' => '/\X/u',
                'piece_length' => 3,
                'messages' => ['not_found' => '-', 'refused' => '-', 'unrelated' => '-'],
            ],
        ]);
        $this->assertSame('th', Language::detectOfQuestion('ราคาเท่าไหร่'));
        $this->assertSame(['th'], Language::detect('ใบแจ้งหนี้สำหรับปูนซีเมนต์'));
        $search = new SpacelessPieces(['th' => config('languages.th')]);
        $this->assertNotEmpty($search->getPieces('ราคาเท่าไหร่'));
        $this->assertSame('Thai', $this->actingAs($this->createUser())->getJson('/api/state')->json('labels.languages.th'));
    }

    public function test_the_model_sees_every_table_with_its_meaning(): void
    {
        $description = AgentViews::getDescription();
        $this->assertCount(count(AgentViews::getNames()), explode("\n", $description));
        foreach (AgentViews::getNames() as $table) {
            $this->assertMatchesRegularExpression("/^$table\([a-z].*\): \w/m", $description);
        }
    }

    public function test_a_provider_needs_only_an_entry_in_the_configuration(): void
    {
        $connector = new Connector();
        config([
            'connector.provider' => 'example',
            'connector.key' => '',
            'connector.model' => 'm',
            'connector.base_url' => '',
        ]);
        $this->assertSame('AI_PROVIDER has an unknown value.', $connector->findProblem());
        config([
            'providers.example' =>
                [
                    'driver' => 'mistral',
                    'url' => 'https://ai.example',
                    'requires' => ['key', 'model'],
                    'is_always_paid' => true,
                ] + config('providers.anthropic'),
        ]);
        $this->assertSame('No key for the AI system is set.', $connector->findProblem());
        config(['connector.key' => 'k']);
        $this->assertNull($connector->findProblem());
        $connector->register();
        $this->assertSame(
            ['driver' => 'mistral', 'key' => 'k', 'url' => 'https://ai.example'],
            config('ai.providers.demo'),
        );
    }

    /** The browser has no access to the enums of the backend, so its copy is compared here. */
    public function test_the_user_interface_uses_the_same_values(): void
    {
        preg_match_all(
            '/export const (\w+) = Object\.freeze\(\{(.*?)\}\)/',
            file_get_contents(base_path('frontend/src/enums.js')),
            $enums,
            PREG_SET_ORDER,
        );
        $this->assertNotEmpty($enums);
        foreach ($enums as [, $enum, $body]) {
            preg_match_all("/(\w+): '(\w+)'/", $body, $values, PREG_SET_ORDER);
            foreach ($values as [, $name, $value]) {
                $this->assertSame($value, constant("App\\Enums\\$enum::$name")->value);
            }
        }
    }

    public function test_the_names_of_boolean_columns_show_it(): void
    {
        $columns = DB::table('information_schema.columns')
            ->whereIn('table_schema', ['app', 'docs', 'company', 'agent'])
            ->where('column_type', 'tinyint(1)')
            ->get(['table_schema as schema', 'table_name as table', 'column_name as name']);
        $this->assertNotEmpty($columns);
        $wrong = $columns->reject(fn($column) => preg_match(BooleanNames::PATTERN, $column->name));
        $this->assertSame([], $wrong->map(fn($c) => "$c->schema.$c->table.$c->name")->values()->all());
    }

    public function test_the_words_on_forms_fit_the_enums(): void
    {
        foreach (Language::getAll('forms') as $code => $forms) {
            $this->assertSame(FormLabel::getValues(), array_keys($forms['labels']), "Labels for $code");
            $this->assertSame(ProductTableColumn::getValues(), array_keys($forms['columns']), "Columns for $code");
            foreach (['clause', 'validity', 'draft', 'version'] as $pattern) {
                // An empty pattern would fit every text.
                $this->assertSame(0, preg_match("/{$forms[$pattern]}/iu", ''), "$pattern for $code");
            }
        }
        $this->assertSame(Language::getCodes(), array_keys(Language::getAll('forms')));
    }
}

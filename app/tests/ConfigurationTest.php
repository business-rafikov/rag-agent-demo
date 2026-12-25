<?php

namespace Tests;

use App\Ai\Connector;
use App\Enums\FormLabel;
use App\Enums\KeywordIndex;
use App\Enums\TableColumn;
use App\Languages\Custom\CustomLanguage;
use App\Languages\Language;
use App\Search\Search;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

/** Lists exist once: in app/Enums or in a file of config/. */
class ConfigurationTest extends TestCase
{
    public function test_every_language_is_complete(): void
    {
        $installed = explode("\n", Process::fromShellCommandline('tesseract --list-langs')->mustRun()->getOutput());
        foreach (config('languages') as $code => $language) {
            $this->assertContains($language['ocr'], $installed, "Text recognition for $code");
            $this->assertContains($language['direction'], ['ltr', 'rtl']);
            $this->assertNotFalse($language['script'] ? preg_match("/\\p{{$language['script']}}/u", 'a') : isset($language['words']));
            $this->assertNotEmpty($language['messages']['not_found']);
            $this->assertNotEmpty($language['messages']['refused']);
            foreach ($language['digits'] ?? [] as $digits) {
                $this->assertSame(10, mb_strlen($digits));
            }
            if ($language['index'] === KeywordIndex::Spaceless) {
                $this->assertNotFalse(preg_match($language['piece'], 'a'));
                $this->assertGreaterThan(0, $language['piece_length']);
            }
        }
        foreach (Language::custom() as $language) {
            $this->assertInstanceOf(CustomLanguage::class, $language);
            $this->assertTrue(Schema::hasColumns('docs.search_text', array_keys($language->columns('ደረሰኝ'))));
        }
    }

    public function test_a_language_needs_only_an_entry_in_the_configuration(): void
    {
        config(['languages.th' => ['name' => 'Thai', 'direction' => 'ltr', 'script' => 'Thai', 'index' => KeywordIndex::Spaceless, 'ocr' => 'tha', 'piece' => '/\X/u', 'piece_length' => 3, 'messages' => ['not_found' => '-', 'refused' => '-']]]);
        $this->assertSame('th', Language::ofQuestion('ราคาเท่าไหร่'));
        $this->assertSame(['th'], Language::detect('ใบแจ้งหนี้สำหรับปูนซีเมนต์'));
        $this->assertNotEmpty(Search::spacelessPieces('ราคาเท่าไหร่'));
        $this->assertSame('Thai', $this->actingAs($this->user())->getJson('/api/state')->json('labels.languages.th'));
    }

    public function test_a_provider_needs_only_an_entry_in_the_configuration(): void
    {
        $connector = new Connector;
        config(['demo.ai.provider' => 'example', 'demo.ai.key' => '', 'demo.ai.model' => 'm', 'demo.ai.base_url' => '']);
        $this->assertSame('AI_PROVIDER has an unknown value.', $connector->problem());
        config(['providers.example' => ['driver' => 'mistral', 'url' => 'https://ai.example', 'requires' => ['key', 'model'], 'always_paid' => true] + config('providers.anthropic')]);
        $this->assertSame('No key for the AI system is set.', $connector->problem());
        config(['demo.ai.key' => 'k']);
        $this->assertNull($connector->problem());
        $connector->register();
        $this->assertSame(['driver' => 'mistral', 'key' => 'k', 'url' => 'https://ai.example'], config('ai.providers.demo'));
    }

    /** The browser has no access to the enums of the backend, so its copy is compared here. */
    public function test_the_user_interface_uses_the_same_values(): void
    {
        preg_match_all('/export const (\w+) = Object\.freeze\(\{(.*?)\}\)/', file_get_contents(base_path('frontend/src/enums.js')), $enums, PREG_SET_ORDER);
        $this->assertNotEmpty($enums);
        foreach ($enums as [, $enum, $body]) {
            preg_match_all("/(\w+): '(\w+)'/", $body, $values, PREG_SET_ORDER);
            foreach ($values as [, $name, $value]) {
                $this->assertSame($value, constant("App\\Enums\\$enum::$name")->value);
            }
        }
    }

    public function test_the_words_on_forms_fit_the_enums(): void
    {
        $this->assertSame(FormLabel::values(), array_keys(config('forms.labels')));
        $this->assertSame(TableColumn::values(), array_keys(config('forms.columns')));
    }
}

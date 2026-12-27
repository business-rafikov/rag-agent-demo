<?php

declare(strict_types=1);

namespace App\Import\Readers;

use App\Import\Content;
use App\Languages\Language;
use App\Support\Text;
use DOMElement;
use Illuminate\Support\Facades\File;

/** Electronic invoices. Each supplier uses its own names; all known ones are in config/formats.php. */
final class XmlReader implements FormatReader
{
    /** @var array<string, mixed> */
    private array $names;

    /** @var array<string, string> name => value; "seller/name" is the name inside the element "seller" */
    private array $values = [];

    /** @var list<array<string, string>> product lines */
    private array $lines = [];

    /** @var list<string> readable text */
    private array $text = [];

    public function __construct()
    {
        $this->names = config('formats.electronic_invoice');
    }

    public function read(string $file): Content
    {
        $this->walk(SafeXml::parse(File::get($file))->documentElement, '');
        $content = new Content();
        $content->fields = $this->getFields($this->names['fields'], $this->values);
        $content->fields['lines'] = array_map(fn($line) => $this->getFields($this->names['line'], $line), $this->lines);
        $language = $this->values[$this->names['language']] ?? null;
        $content->ownWords = implode("\n", [
            $content->fields['supplier'] ?? '',
            ...array_column($content->fields['lines'], 'description'),
        ]);
        $content->language = Language::exists($language) ? $language : $this->detectLanguage($content->ownWords);
        $content->addTextPage(implode("\n", $this->text));

        return $content;
    }

    /** The few words of an invoice are compared like a question if the rules for longer texts find nothing special. */
    private function detectLanguage(string $words): string
    {
        $languages = Language::detect($words);

        return $languages === [Language::getFallback()] ? Language::detectOfQuestion($words) : implode(',', $languages);
    }

    /**
     * @param  array<string, list<string>>  $fields  field => its possible names
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private function getFields(array $fields, array $values): array
    {
        $found = [];
        foreach ($fields as $field => $names) {
            $name = array_find($names, fn($name) => isset($values[$name]));
            $name !== null && ($found[$field] = $values[$name]);
        }

        return $found;
    }

    /** Collects the values of an element and writes it as readable text. */
    private function walk(DOMElement $element, string $party): void
    {
        $name = strtolower($element->localName);
        $children = array_values(
            array_filter(iterator_to_array($element->childNodes), fn($n) => $n instanceof DOMElement),
        );
        $attributes = $this->getAttributes($element);
        if (in_array($name, $this->names['line_elements'], true) && ($children || count($attributes) > 2)) {
            $this->addLine($children, $attributes);

            return;
        }
        if ($name === $this->names['party']) {
            $party = strtolower($attributes[$this->names['party_role']] ?? '');
        } elseif (in_array($name, $this->names['party_elements'], true) && $children) {
            $party = $name;
        }
        foreach ($attributes as $key => $value) {
            $this->setValue($party, $key, $value);
        }
        if ($attributes && $name !== $this->names['root']) {
            $this->text[] = "{$element->localName}: " . implode(' | ', $this->getPairs($attributes));
        }
        $value = trim(Text::clean($element->textContent));
        if (!$children && $value !== '') {
            $this->setValue($party, $name, $value);
            $this->text[] = "{$element->localName}: $value";
        }
        if ($children && !$attributes && $element->parentNode instanceof DOMElement) {
            $this->text[] = $element->localName;
        }
        foreach ($children as $child) {
            $this->walk($child, $party);
        }
    }

    /** @param list<DOMElement> $children */
    private function addLine(array $children, array $attributes): void
    {
        $line = $attributes;
        $parts = $this->getPairs($attributes);
        foreach ($children as $child) {
            $value = trim(Text::clean($child->textContent));
            $line[strtolower($child->localName)] = $value;
            if ($unit = $child->getAttribute($this->names['unit_attribute'])) {
                $line[$this->names['line']['unit'][0]] = $unit;
                $value .= " $unit";
            }
            $parts[] = "{$child->localName}: $value";
        }
        $this->lines[] = $line;
        $this->text[] = implode(' | ', $parts);
    }

    /** @return array<string, string> */
    private function getAttributes(DOMElement $element): array
    {
        $attributes = [];
        foreach ($element->attributes as $attribute) {
            $attributes[strtolower($attribute->nodeName)] = trim(Text::clean($attribute->value));
        }

        return $attributes;
    }

    /** The first value of a name counts. */
    private function setValue(string $party, string $name, string $value): void
    {
        $this->values[$party !== '' ? "$party/$name" : $name] ??= $value;
    }

    /** @return list<string> */
    private function getPairs(array $values): array
    {
        return array_map(fn($name, $value) => "$name: $value", array_keys($values), $values);
    }
}

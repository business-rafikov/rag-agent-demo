<?php

declare(strict_types=1);

namespace App\Import\Readers;

use App\Import\Content;
use App\Support\Text;
use DOMNode;
use DOMXPath;

/** Word files. The names of the XML elements are in config/formats.php. */
final class WordReader implements FormatReader
{
    /** @var array<string, mixed> */
    private array $structure;

    private DOMXPath $xpath;

    public function __construct()
    {
        $this->structure = config('formats.word');
    }

    public function read(string $file): Content
    {
        $this->xpath = new DOMXPath(SafeXml::parse(SafeZip::readEntry($file, $this->structure['file'])));
        $this->xpath->registerNamespace($this->structure['prefix'], $this->structure['namespace']);
        $lines = $rows = [];
        foreach ($this->xpath->query($this->structure['blocks']) as $block) {
            if ($block->localName === $this->structure['paragraph']) {
                $lines[] = $this->readParagraph($block);
            }
            $isTable = $block->localName === $this->structure['table'];
            foreach ($isTable ? $this->xpath->query($this->structure['rows'], $block) : [] as $row) {
                $this->addRow($this->readCells($row), $lines, $rows);
            }
        }
        $content = new Content();
        $content->addTextPage(implode("\n", array_filter($lines, fn($l) => $l !== '')), $rows);

        return $content;
    }

    private function readParagraph(DOMNode $paragraph): string
    {
        $text = '';
        foreach ($this->xpath->query($this->structure['pieces'], $paragraph) as $node) {
            $text .= $this->structure['replaced'][$node->localName] ?? $node->textContent;
        }

        return trim(Text::clean($text));
    }

    /** @return list<string> */
    private function readCells(DOMNode $row): array
    {
        $text = fn($cell) => implode(
            "\n",
            array_filter(
                array_map(
                    fn($p) => $this->readParagraph($p),
                    iterator_to_array($this->xpath->query($this->structure['cell_paragraphs'], $cell), false),
                ),
                fn($t) => $t !== '',
            ),
        );

        return array_map($text, iterator_to_array($this->xpath->query($this->structure['cells'], $row), false));
    }

    private function addRow(array $cells, array &$lines, array &$rows): void
    {
        // Two languages side by side: each cell is a text of its own.
        if (max(array_map(mb_strlen(...), $cells) ?: [0]) > config('reading.word_cell')) {
            array_push($lines, ...$cells);

            return;
        }
        $cells = array_map(fn($c) => str_replace("\n", ' / ', $c), $cells);
        $rows[] = $cells;
        $lines[] = implode(' | ', $cells);
    }
}

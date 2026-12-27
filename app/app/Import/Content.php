<?php

declare(strict_types=1);

namespace App\Import;

/** What was read from one file, the same for all formats. */
final class Content
{
    /** @var list<array{text: string, width: ?float, height: ?float, words: ?list<array>, rows: list<list<array{text: string, left: float, right: float, top: float, bottom: float}>>}> */
    public array $pages = [];

    /** Average confidence of the text recognition in percent; null if the file contains real text. */
    public ?float $ocrConfidence = null;

    /** @var array<string, mixed> values that the format itself names, such as the fields of an electronic invoice */
    public array $fields = [];

    public ?string $title = null;

    /** Text without fixed words of the format, such as "From:" or the names of XML fields. Shows the language better. */
    public ?string $ownWords = null;

    /** Language, if the file states it. */
    public ?string $language = null;

    /** @param list<list<string>> $rows */
    public function addTextPage(string $text, array $rows = []): void
    {
        $cells = array_map(
            fn($y, $row) => array_map(
                fn($x, $cell) => [
                    'text' => $cell,
                    'left' => $x * 100.0,
                    'right' => $x * 100.0 + 90,
                    'top' => $y * 10.0,
                    'bottom' => $y * 10.0 + 8,
                ],
                array_keys($row),
                $row,
            ),
            array_keys($rows),
            $rows,
        );
        $this->pages[] = ['text' => $text, 'width' => null, 'height' => null, 'words' => null, 'rows' => $cells];
    }

    public function getText(): string
    {
        return implode("\n", array_column($this->pages, 'text'));
    }
}

<?php

declare(strict_types=1);

namespace App\Import;

use App\Languages\Language;
use FFI;
use RuntimeException;

/** Reads PDF files with the PDFium library. A damaged file can crash PHP, so this runs in one process per file. */
final class Pdfium
{
    /** Page objects and marks are declared as numbers, because they are compared with each other. */
    private const string HEADER = <<<'C'
    /* Library and document */
    void FPDF_InitLibrary(void);
    void* FPDF_LoadDocument(const char* path, const char* password);
    int FPDF_GetPageCount(void* document);
    void* FPDF_LoadPage(void* document, int index);
    void FPDF_ClosePage(void* page);
    double FPDF_GetPageWidth(void* page);
    double FPDF_GetPageHeight(void* page);

    /* Text */
    void* FPDFText_LoadPage(void* page);
    void FPDFText_ClosePage(void* text);
    int FPDFText_CountChars(void* text);
    unsigned int FPDFText_GetUnicode(void* text, int index);
    int FPDFText_IsGenerated(void* text, int index);
    uintptr_t FPDFText_GetTextObject(void* text, int index);
    int FPDFText_GetCharOrigin(void* text, int index, double* x, double* y);
    int FPDFText_GetLooseCharBox(void* text, int index, float* box);
    int FPDFTextObj_GetFontSize(uintptr_t object, float* size);
    int FPDFText_GetCharBox(void* text, int index, double* left, double* right, double* bottom, double* top);

    /* Marks of page objects, which contain the original text */
    int FPDFPageObj_CountMarks(uintptr_t object);
    uintptr_t FPDFPageObj_GetMark(uintptr_t object, unsigned long index);
    int FPDFPageObjMark_GetParamBlobValue(
        uintptr_t mark,
        const char* key,
        unsigned char* buffer,
        unsigned long length,
        unsigned long* needed
    );

    /* Page objects */
    int FPDFPage_CountObjects(void* page);
    uintptr_t FPDFPage_GetObject(void* page, int index);
    int FPDFPageObj_GetType(uintptr_t object);
    int FPDFPageObj_GetBounds(uintptr_t object, float* left, float* bottom, float* right, float* top);
    int FPDFPageObj_GetMatrix(uintptr_t object, float* matrix);

    /* Page as an image */
    void* FPDFBitmap_Create(int width, int height, int alpha);
    int FPDFBitmap_FillRect(void* bitmap, int left, int top, int width, int height, unsigned long color);
    void FPDF_RenderPageBitmap(
        void* bitmap,
        void* page,
        int x,
        int y,
        int width,
        int height,
        int rotate,
        int flags
    );
    void* FPDFBitmap_GetBuffer(void* bitmap);
    int FPDFBitmap_GetStride(void* bitmap);
    void FPDFBitmap_Destroy(void* bitmap);
    C;

    /** Number of the kind "text" among the page objects */
    private const int TEXT_OBJECT = 1;

    private FFI $lib;

    private FFI\CData $document;

    public function __construct(string $file)
    {
        $this->lib = FFI::cdef(self::HEADER, config('import.pdfium'));
        $this->lib->FPDF_InitLibrary();
        $document = $this->lib->FPDF_LoadDocument($file, null);
        if ($document === null || FFI::isNull($document)) {
            throw new RuntimeException('The PDF file cannot be opened');
        }
        $this->document = $document;
    }

    public function getPageCount(): int
    {
        return $this->lib->FPDF_GetPageCount($this->document);
    }

    /**
     * Words with their position, in the order of the file.
     *
     * Programs such as Chrome store the spelling of joined letters (Khmer, Hindi, Arabic) in marks called "ActualText".
     * PDFium's own text function repeats or splits such groups, so the text objects and their marks are read directly.
     *
     * @return array{width: float, height: float, words: list<array{string, float, float, float, float}>}
     */
    public function readPage(int $index): array
    {
        $page = $this->lib->FPDF_LoadPage($this->document, $index);
        $width = $this->lib->FPDF_GetPageWidth($page);
        $height = $this->lib->FPDF_GetPageHeight($page);
        $text = $this->lib->FPDFText_LoadPage($page);

        $words = [];
        $run = [];
        foreach ($this->getPieces($page, $text, $height) as $piece) {
            $last = end($run);
            if (
                $last
                && min($last[6], $piece[6]) - max($last[5], $piece[5]) <
                    config('reading.layout.same_row') * min($last[7], $piece[7])
            ) {
                array_push($words, ...$this->splitWords($run));
                $run = [];
            }
            $run[] = $piece;
        }
        array_push($words, ...$this->splitWords($run));
        $this->lib->FPDFText_ClosePage($text);
        $this->lib->FPDF_ClosePage($page);

        return ['width' => $width, 'height' => $height, 'words' => $words];
    }

    /**
     * Letters or joined groups of letters: [text, left, top, right, bottom, line top, line bottom, font size].
     *
     * @return list<array{string, float, float, float, float, float, float, float}>
     */
    private function getPieces(FFI\CData $page, FFI\CData $text, float $height): array
    {
        $letters = $this->getLetters($text, $height);
        $pieces = [];
        // The mark to which the last piece belongs; several objects can share one.
        $mark = null;
        $count = $this->lib->FPDFPage_CountObjects($page);
        for ($i = 0; $i < $count; $i++) {
            $object = $this->lib->FPDFPage_GetObject($page, $i);
            if ($this->lib->FPDFPageObj_GetType($object) !== self::TEXT_OBJECT) {
                continue;
            }
            $line = $this->getLine($object, $height);
            [$spelling, $id] = $this->getActualText($object);
            if ($spelling === null) {
                $mark = null;
                $visible = array_filter(
                    $letters[$object] ?? [],
                    fn($letter) => !preg_match('/^[\s\x{00a0}\x{202f}]$/u', $letter[0]),
                );
                array_push($pieces, ...array_map(fn($letter) => [...$letter, ...$line], array_values($visible)));

                continue;
            }
            $isEmpty = trim($spelling) === '';
            if ($id === $mark) {
                $pieces[] = $this->widen(array_pop($pieces), $this->getArea($object, $height));
            } elseif (!$isEmpty) {
                $pieces[] = [$spelling, ...$this->getArea($object, $height), ...$line];
            }
            $mark = $isEmpty ? null : $id;
        }

        return $pieces;
    }

    /** @return array<int, list<array{string, float, float, float, float}>> text object => its letters with their edges */
    private function getLetters(FFI\CData $text, float $height): array
    {
        $box = $this->lib->new('double[4]');
        $loose = $this->lib->new('float[4]');
        $origin = $this->lib->new('double[2]');
        $previous = null;
        $letters = [];
        foreach ($this->getCharacters($text) as $i => $letter) {
            $object = $this->lib->FPDFText_GetTextObject($text, $i);
            if ($object === 0) {
                continue;
            }
            $this->lib->FPDFText_GetCharBox(
                $text,
                $i,
                FFI::addr($box[0]),
                FFI::addr($box[1]),
                FFI::addr($box[2]),
                FFI::addr($box[3]),
            );
            // The loose box includes the space the letter takes in the line: left, top, right, bottom.
            $this->lib->FPDFText_GetLooseCharBox($text, $i, $loose);
            $this->lib->FPDFText_GetCharOrigin($text, $i, FFI::addr($origin[0]), FFI::addr($origin[1]));
            $place = [$object, $origin[0], $origin[1]];
            if ($place === $previous) {
                // One glyph that stands for several letters, for example the Arabic lam-alef.
                $last = array_key_last($letters[$object]);
                $letters[$object][$last][0] .= $letter;
                $letters[$object][$last][3] = max($letters[$object][$last][3], $box[1]);

                continue;
            }
            $previous = $place;
            $letters[$object][] = [
                $letter,
                min($box[0], $loose[0]),
                $height - $box[3],
                max($box[1], $loose[2]),
                $height - $box[2],
            ];
        }

        return $letters;
    }

    /**
     * The characters of the file. PDFium counts in UTF-16, where rare characters take two places.
     *
     * @return iterable<int, string> number of the last place => character
     */
    private function getCharacters(FFI\CData $text): iterable
    {
        $high = null;
        $count = $this->lib->FPDFText_CountChars($text);
        for ($i = 0; $i < $count; $i++) {
            $code = $this->lib->FPDFText_GetUnicode($text, $i);
            if ($code >= 0xd800 && $code < 0xdc00) {
                $high = $code;

                continue;
            }
            if ($high !== null) {
                $code = 0x10000 + (($high - 0xd800) << 10) + ($code - 0xdc00);
                $high = null;
            }
            // Empty for numbers that are no characters
            $letter = (string) mb_chr($code, 'UTF-8');
            if ($code !== 0 && $code !== 0xfffe && $letter !== '' && $this->lib->FPDFText_IsGenerated($text, $i) !== 1) {
                yield $i => $letter;
            }
        }
    }

    /** @return array{float, float, float} top and bottom of the line of a text object, and its font size */
    private function getLine(int $object, float $height): array
    {
        $size = $this->lib->new('float[1]');
        $matrix = $this->lib->new('float[6]');
        $this->lib->FPDFTextObj_GetFontSize($object, $size);
        $this->lib->FPDFPageObj_GetMatrix($object, $matrix);
        $em = max(1.0, $size[0] * max(hypot($matrix[0], $matrix[1]), hypot($matrix[2], $matrix[3])));
        $baseline = $height - $matrix[5];
        ['above' => $above, 'under' => $under] = config('reading.layout.line');

        return [$baseline - $above * $em, $baseline + $under * $em, $em];
    }

    /** @return array{float, float, float, float} left, top, right, bottom */
    private function getArea(int $object, float $height): array
    {
        $bounds = $this->lib->new('float[4]');
        $this->lib->FPDFPageObj_GetBounds(
            $object,
            FFI::addr($bounds[0]),
            FFI::addr($bounds[1]),
            FFI::addr($bounds[2]),
            FFI::addr($bounds[3]),
        );

        return [$bounds[0], $height - $bounds[3], $bounds[2], $height - $bounds[1]];
    }

    /** Adds the area of a further object to a piece. */
    private function widen(array $piece, array $area): array
    {
        return [
            $piece[0],
            min($piece[1], $area[0]),
            min($piece[2], $area[1]),
            max($piece[3], $area[2]),
            max($piece[4], $area[3]),
            ...array_slice($piece, 5),
        ];
    }

    /** @return array{?string, ?int} the spelling stored for this object and the number of its mark */
    private function getActualText(int $object): array
    {
        $length = $this->lib->new('unsigned long[1]');
        for ($i = $this->lib->FPDFPageObj_CountMarks($object) - 1; $i >= 0; $i--) {
            $mark = $this->lib->FPDFPageObj_GetMark($object, $i);
            if (
                $this->lib->FPDFPageObjMark_GetParamBlobValue($mark, 'ActualText', null, 0, $length) !== 1
                || $length[0] < 2
            ) {
                continue;
            }
            $buffer = $this->lib->new('unsigned char[' . $length[0] . ']');
            $this->lib->FPDFPageObjMark_GetParamBlobValue($mark, 'ActualText', $buffer, $length[0], $length);
            $bytes = FFI::string($this->lib->cast('char*', FFI::addr($buffer)), $length[0]);
            $spelling = str_starts_with($bytes, "\xFE\xFF")
                ? mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE')
                : mb_convert_encoding($bytes, 'UTF-8', 'ISO-8859-1');

            return [$spelling, $mark];
        }

        return [null, null];
    }

    /**
     * Splits one row of letters into words at the gaps between them.
     *
     * @return list<array{string, float, float, float, float}>
     */
    private function splitWords(array $run): array
    {
        if (!$run) {
            return [];
        }
        usort($run, fn($a, $b) => $a[1] <=> $b[1]);
        $layout = config('reading.layout');
        $wide = Language::getWideLetters();
        $groups = [];
        $right = null;
        foreach ($run as $i => $piece) {
            $gap = $right === null ? INF : $piece[1] - $right;
            // Thousands are separated by a narrow gap in French and Russian: "5 404,00" is one number.
            $isNumber =
                $right !== null
                && $gap < $layout['thousands_gap'] * $piece[7]
                && ctype_digit($piece[0])
                && preg_match('/\d$/', end($groups)[count(end($groups)) - 1][0])
                && preg_match('/^\d{3}(?!\d)/', implode('', array_column(array_slice($run, $i, 4), 0)))
                && preg_match('/^\d{1,3}( \d{3})*$/', implode('', array_column(end($groups), 0)));
            $limit = preg_match($wide, $piece[0] . ($run[$i - 1][0] ?? ''))
                ? $layout['word_gap_wide']
                : $layout['word_gap'];
            if ($gap > $limit * $piece[7] && !$isNumber) {
                $groups[] = [];
            } elseif ($isNumber && $gap > $limit * $piece[7]) {
                $groups[count($groups) - 1][] = [' ', ...array_slice($piece, 1)];
            }
            $groups[count($groups) - 1][] = $piece;
            $right = max($right ?? 0, $piece[3]);
        }

        return array_map(function (array $group) {
            $text = implode('', array_column($group, 0));
            if (Layout::isRtl($text)) {
                $text = $this->keepNumbers(array_column(array_reverse($group), 0));
            } elseif (preg_match('/^%[\d٠-٩.,]+$/u', $text)) {
                $text = mb_substr($text, 1) . '%';
            }

            // Brackets are stored mirrored in right-to-left text.
            $text = preg_replace('/^[()]([^()]*)[()]$/u', '($1)', $text);

            return [
                $text,
                min(array_column($group, 1)),
                min(array_column($group, 2)),
                max(array_column($group, 3)),
                max(array_column($group, 4)),
            ];
        }, $groups);
    }

    /** Numbers and Latin letters inside a right-to-left word are read from left to right. */
    private function keepNumbers(array $pieces): string
    {
        return preg_replace_callback(
            '/[A-Za-z0-9٠-٩](?:[A-Za-z0-9٠-٩.,\/:-]*[A-Za-z0-9٠-٩])?/u',
            fn($m) => implode('', array_reverse(mb_str_split($m[0]))),
            implode('', $pieces),
        );
    }

    /** Writes the page as an uncompressed image. */
    public function saveImage(int $index, int $dpi, string $path): void
    {
        $page = $this->lib->FPDF_LoadPage($this->document, $index);
        $width = (int) round(($this->lib->FPDF_GetPageWidth($page) * $dpi) / 72);
        $height = (int) round(($this->lib->FPDF_GetPageHeight($page) * $dpi) / 72);
        if ($width * $height > config('reading.ocr.pixels')) {
            throw new RuntimeException('The page is too large');
        }
        $bitmap = $this->lib->FPDFBitmap_Create($width, $height, 0);
        $this->lib->FPDFBitmap_FillRect($bitmap, 0, 0, $width, $height, 0xffffffff);
        $this->lib->FPDF_RenderPageBitmap($bitmap, $page, 0, 0, $width, $height, 0, 0);
        $size = $this->lib->FPDFBitmap_GetStride($bitmap) * $height;
        $pixels = FFI::string($this->lib->cast('char*', $this->lib->FPDFBitmap_GetBuffer($bitmap)), $size);
        $meter = (int) round($dpi / 0.0254);
        // BMP header, 32 bits per pixel, rows from top to bottom
        $header =
            'BM' .
            pack('VvvV', 54 + $size, 0, 0, 54) .
            pack('VVVvvVVVVVV', 40, $width, 0x100000000 - $height, 1, 32, 0, $size, $meter, $meter, 0, 0);
        file_put_contents($path, $header . $pixels);
        $this->lib->FPDFBitmap_Destroy($bitmap);
        $this->lib->FPDF_ClosePage($page);
    }
}

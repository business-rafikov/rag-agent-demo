<?php

declare(strict_types=1);

namespace App\Import\Readers;

use App\Import\Content;
use App\Import\Layout;
use App\Import\Ocr;
use App\Import\Pdfium;
use App\Support\Text;
use Illuminate\Support\Facades\File;
use RuntimeException;

/** PDF files, also scans. */
final class PdfReader implements FormatReader
{
    public function read(string $file): Content
    {
        $content = new Content();
        $pdf = new Pdfium($file);
        $count = $pdf->getPageCount();
        if ($count > config('demo.import.max_pages')) {
            throw new RuntimeException('The document has too many pages');
        }
        $confidence = [];
        for ($i = 0; $i < $count; $i++) {
            $page = $pdf->readPage($i);
            $words = $straight = array_values(array_filter($this->clean($page['words']), fn($w) => $w[0] !== ''));
            // A page with almost no text is a scan.
            $isScan = mb_strlen(implode('', array_column($words, 0))) < config('reading.ocr.page_letters');
            if ($isScan) {
                ['words' => $words, 'straight' => $straight, 'confidence' => $confidence[]] = $this->readScan($pdf, $i);
            }
            [$text, $places] = $this->getText($words, $straight, $isScan);
            $content->pages[] = [
                'text' => $text,
                'width' => $page['width'],
                'height' => $page['height'],
                'words' => $places,
                'rows' => Layout::getRows($straight),
            ];
        }
        if ($confidence) {
            $content->ocrConfidence = round(array_sum($confidence) / count($confidence), 1);
        }

        return $content;
    }

    /** @return array{words: list<array>, straight: list<array>, confidence: float} */
    private function readScan(Pdfium $pdf, int $page): array
    {
        $name = tempnam(sys_get_temp_dir(), 'page');
        $image = "$name.bmp";
        try {
            $pdf->saveImage($page, config('reading.ocr.dpi'), $image);
            $scan = new Ocr()->read($image);
        } finally {
            File::delete([$image, $name]);
        }

        return ['words' => $this->clean($scan['words']), 'straight' => $this->clean($scan['straight'])] + $scan;
    }

    /**
     * The text follows the straightened rows, but the positions must fit the page as it is.
     *
     * @return array{string, list<array>} text; start, length and the four edges of each word
     */
    private function getText(array $words, array $straight, bool $scan): array
    {
        foreach ($straight as $n => $word) {
            $straight[$n][5] = $n;
        }
        [$text, $positions, $order] = Layout::getText($straight, $scan);
        $places = [];
        foreach ($positions as $n => [$start, $length]) {
            $edges = array_slice($words[$order[$n]], 1, 4);
            $places[] = [$start, $length, ...array_map(fn($edge) => round($edge, 1), $edges)];
        }

        return [$text, $places];
    }

    private function clean(array $words): array
    {
        return array_map(fn($w) => [Text::clean($w[0]), ...array_slice($w, 1)], $words);
    }
}

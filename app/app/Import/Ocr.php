<?php

declare(strict_types=1);

namespace App\Import;

use App\Languages\Language;
use GdImage;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/** Reads scans with Tesseract. */
final class Ocr
{
    /**
     * "words" have their position on the page as it was scanned, "straight" on the page after it was turned.
     *
     * @return array{words: list<array{string, float, float, float, float}>, straight: list<array{string, float, float, float, float}>, confidence: float}
     */
    public function read(string $image): array
    {
        $scan = imagecreatefrombmp($image);
        imagefilter($scan, IMG_FILTER_GRAYSCALE);
        $angle = $this->angle($scan);
        $turned = abs($angle) >= config('reading.ocr.angle.smallest') ? imagerotate($scan, $angle, 0xffffff) : $scan;
        $file = $image . '.png';
        try {
            imagepng($turned, $file, 1);

            // First pass with all languages shows which script the page has, the second reads it with the right models only.
            $models = Language::all('ocr');
            $english = $models[Language::fallback()];
            $lang = $this->language($this->tesseract($file, implode('+', $models)));
            $rows = $this->tesseract($file, $lang === Language::fallback() ? $english : "{$models[$lang]}+$english");
            if ($lang !== Language::fallback()) {
                $rows = $this->withNumbers($rows, $this->tesseract($file, $english), $lang);
            }
        } finally {
            File::delete($file);
        }

        $words = $straight = [];
        $confidence = $length = 0;
        $scale = 72 / config('reading.ocr.dpi');
        [$cos, $sin] = [cos(deg2rad($angle)), sin(deg2rad($angle))];
        foreach ($rows as $row) {
            $straight[] = [
                $row['text'],
                $row['left'] * $scale,
                $row['top'] * $scale,
                ($row['left'] + $row['width']) * $scale,
                ($row['top'] + $row['height']) * $scale,
            ];
            // Turn the middle of the word back to its place on the scan.
            $x = $row['left'] + $row['width'] / 2 - imagesx($turned) / 2;
            $y = $row['top'] + $row['height'] / 2 - imagesy($turned) / 2;
            $left = $x * $cos - $y * $sin + imagesx($scan) / 2 - $row['width'] / 2;
            $top = $x * $sin + $y * $cos + imagesy($scan) / 2 - $row['height'] / 2;
            $words[] = [
                $row['text'],
                $left * $scale,
                $top * $scale,
                ($left + $row['width']) * $scale,
                ($top + $row['height']) * $scale,
            ];
            $confidence += $row['conf'] * mb_strlen($row['text']);
            $length += mb_strlen($row['text']);
        }

        return [
            'words' => $words,
            'straight' => $straight,
            'confidence' => $length ? round($confidence / $length, 1) : 0.0,
        ];
    }

    /** The angle at which the rows of text are horizontal: there, dark and light rows differ most. */
    private function angle(GdImage $scan): float
    {
        ['width' => $width, 'border' => $border, 'step' => $step, 'dark' => $limit, 'search' => $search] = config(
            'reading.ocr.angle',
        );
        $small = imagescale($scan, $width);
        $score = function (float $angle) use ($small, $border, $step, $limit): float {
            $image = imagerotate($small, $angle, 0xffffff);
            $score = 0.0;
            $previous = null;
            for ($y = $border; $y < imagesy($image) - $border; $y++) {
                $dark = 0;
                for ($x = $border; $x < imagesx($image) - $border; $x += $step) {
                    $dark += max(0, $limit - (imagecolorat($image, $x, $y) & 255));
                }
                $score += $previous === null ? 0 : ($dark - $previous) ** 2;
                $previous = $dark;
            }

            return $score;
        };
        $best = 0.0;
        foreach ($search as ['steps' => $steps, 'size' => $size]) {
            $scores = [];
            foreach (range(-$steps, $steps) as $i) {
                $scores[(string) ($best + $i * $size)] = $score($best + $i * $size);
            }
            arsort($scores);
            $best = (float) array_key_first($scores);
        }

        return round($best, 1);
    }

    /**
     * The models for other scripts often lose the digit 1 and misread codes. The model of the first language, English, reads those better,
     * so its numbers and codes replace the words at the same place.
     */
    private function withNumbers(array $rows, array $english, string $lang): array
    {
        ['confidence' => $confidence, 'same_place' => $samePlace, 'wider' => $wider] = config('reading.ocr');
        $added = [];
        foreach ($english as $number) {
            // Some scripts have digits of their own, which the English model turns into wrong ones.
            $isCode = preg_match(config('reading.ocr.code'), $number['text']);
            $isNumber =
                (Language::all('ocr_numbers')[$lang] ?? true)
                && preg_match(config('reading.ocr.number'), $number['text']);
            if (
                !($isCode && $number['conf'] >= $confidence['code'])
                && !($isNumber && $number['conf'] >= $confidence['number'])
            ) {
                continue;
            }
            $covered = array_filter($rows, fn($row) => $this->overlap($row, $number) > $samePlace);
            // Words with letters of the other script are not numbers.
            if (
                array_filter(
                    $covered,
                    fn($row) => preg_match(Language::otherScripts(), $row['text'])
                        && $row['width'] > $wider * $number['width'],
                )
            ) {
                continue;
            }
            $rows = array_diff_key($rows, $covered);
            $added[] = $number;
        }

        return [...$rows, ...$added];
    }

    /** The shared area as a part of the smaller word. */
    private function overlap(array $a, array $b): float
    {
        $width = min($a['left'] + $a['width'], $b['left'] + $b['width']) - max($a['left'], $b['left']);
        $height = min($a['top'] + $a['height'], $b['top'] + $b['height']) - max($a['top'], $b['top']);

        return $width > 0 && $height > 0
            ? ($width * $height) / max(1, min($a['width'] * $a['height'], $b['width'] * $b['height']))
            : 0.0;
    }

    /** @param list<array<string, mixed>> $rows */
    private function language(array $rows): string
    {
        $text = implode(
            ' ',
            array_map(fn($r) => $r['conf'] >= config('reading.ocr.confidence.word') ? $r['text'] : '', $rows),
        );
        $counts = array_map(fn($script) => preg_match_all("/\\p{{$script}}/u", $text), Language::scripts());
        arsort($counts);
        $total = preg_match_all('/\p{L}/u', $text);
        if (reset($counts) >= max(config('reading.ocr.script_letters'), $total * config('reading.ocr.script_part'))) {
            return key($counts);
        }

        // Among the languages in the Latin script, another one than the first needs a clear sign.
        return array_values(
            array_diff(Language::detect($text), array_keys(Language::scripts()), [Language::fallback()]),
        )[0] ?? Language::fallback();
    }

    /** @return list<array<string, mixed>> */
    private function tesseract(string $image, string $languages): array
    {
        $process = new Process(
            [
                'tesseract',
                $image,
                'stdout',
                '-l',
                $languages,
                '--dpi',
                (string) config('reading.ocr.dpi'),
                '--psm',
                (string) config('reading.ocr.page_mode'),
                'tsv',
            ],
            env: ['OMP_THREAD_LIMIT' => '1'],
            timeout: config('reading.ocr.seconds'),
        );
        $process->mustRun();
        $lines = explode("\n", trim($process->getOutput()));
        $names = explode("\t", array_shift($lines));
        $rows = [];
        foreach ($lines as $line) {
            $values = explode("\t", $line, count($names));
            if (count($values) !== count($names)) {
                continue;
            }
            $row = array_combine($names, $values);
            $row['text'] = trim(preg_replace('/[\x{200e}\x{200f}]/u', '', $row['text']));
            if ((float) $row['conf'] >= config('reading.ocr.lowest') && preg_match('/[\p{L}\p{N}]/u', $row['text'])) {
                $rows[] = $row;
            }
        }

        return $rows;
    }
}

<?php

declare(strict_types=1);

namespace Tests;

use PhpParser\Node;
use PhpParser\Node\Stmt;
use PhpParser\ParserFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/** Checks the MUST rules of CLAUDE.md that a program can check. */
class CodeRulesTest extends TestCase
{
    private const MAX_LEVELS = 3;

    private const NESTING = [
        Stmt\If_::class,
        Stmt\For_::class,
        Stmt\Foreach_::class,
        Stmt\While_::class,
        Stmt\Do_::class,
        Stmt\Switch_::class,
        Stmt\TryCatch::class,
    ];

    public function test_no_method_has_too_many_nested_levels(): void
    {
        $tooDeep = [];
        $folders = array_filter(
            array_map(fn($f) => dirname(__DIR__) . "/$f", [
                'app',
                'config',
                'database',
                'tests',
                '../generator/src',
                '../generator/bin',
                '../generator/tests',
                '../evaluation/scripts',
            ]),
            is_dir(...),
        );
        foreach (Finder::create()->files()->name('*.php')->in($folders) as $file) {
            $code = new ParserFactory()->createForHostVersion()->parse($file->getContents());
            $tooDeep = [
                ...$tooDeep,
                ...array_map(fn($line) => "{$file->getPathname()}:$line", self::findDeepLines($code, 0)),
            ];
        }
        $this->assertSame(
            [],
            $tooDeep,
            'More than ' . self::MAX_LEVELS . ' levels of if, for and so on. Move the inner ones to their own method.',
        );
    }

    /** @return list<int> lines where a level begins that is too deep */
    private static function findDeepLines(mixed $node, int $level): array
    {
        if (is_array($node)) {
            return array_merge(...array_map(fn($n) => self::findDeepLines($n, $level), array_values($node)) ?: [[]]);
        }
        if (!($node instanceof Node)) {
            return [];
        }
        // A named function starts again at zero; a closure belongs to the method around it.
        $level =
            $node instanceof Node\FunctionLike
            && !($node instanceof Node\Expr\Closure)
            && !($node instanceof Node\Expr\ArrowFunction)
                ? 0
                : $level;
        $level += (int) in_array($node::class, self::NESTING, true);
        $inner = array_merge(
            ...array_map(fn($name) => self::findDeepLines($node->$name, $level), $node->getSubNodeNames()) ?: [[]],
        );

        return $level === self::MAX_LEVELS + 1 && in_array($node::class, self::NESTING, true)
            ? [$node->getStartLine(), ...$inner]
            : $inner;
    }
}

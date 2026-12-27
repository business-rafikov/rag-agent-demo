<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/** Calculates arithmetic expressions without running them as code. */
final class Calculator
{
    private const FUNCTIONS = ['sum', 'min', 'max', 'avg', 'abs', 'round'];

    /** @var list<string> */
    private array $tokens;

    private int $depth = 0;

    public function calculate(string $expression): float
    {
        $rest = preg_replace('/\s+/', ' ', strtr($expression, ['×' => '*', '÷' => '/', '−' => '-']));
        preg_match_all('/\G\s*(\d+(?:\.\d+)?|\.\d+|[a-z]+|[-+*\/(),%])/i', $rest, $matches);
        if (strlen(implode('', $matches[0])) !== strlen(rtrim($rest))) {
            throw new InvalidArgumentException(
                'Only numbers, + - * / ( ) and the functions sum, min, max, avg, abs, round are allowed. Write numbers without thousands separators.',
            );
        }
        $this->tokens = array_map(strtolower(...), $matches[1]);
        $value = $this->calculateSum();
        if ($this->tokens) {
            throw new InvalidArgumentException("Unexpected \"{$this->tokens[0]}\".");
        }
        if (!is_finite($value)) {
            throw new InvalidArgumentException('The result is too large.');
        }

        // Removes the tiny errors of binary numbers, such as 0.30000000000000004.
        return round($value, config('tools.calculator.decimals')) + 0.0;
    }

    private function calculateSum(): float
    {
        if (++$this->depth > config('tools.calculator.depth')) {
            throw new InvalidArgumentException('Too many brackets.');
        }
        $value = $this->calculateProduct();
        while (in_array($this->tokens[0] ?? '', ['+', '-'], true)) {
            $value = array_shift($this->tokens) === '+' ? $value + $this->calculateProduct() : $value - $this->calculateProduct();
        }
        $this->depth--;

        return $value;
    }

    private function calculateProduct(): float
    {
        $value = $this->calculateFactor();
        while (in_array($this->tokens[0] ?? '', ['*', '/'], true)) {
            $operator = array_shift($this->tokens);
            $right = $this->calculateFactor();
            if ($operator === '/' && (float) $right === 0.0) {
                throw new InvalidArgumentException('Division by zero.');
            }
            $value = $operator === '*' ? $value * $right : $value / $right;
        }

        return $value;
    }

    private function calculateFactor(): float
    {
        $sign = 1;
        while (in_array($this->tokens[0] ?? '', ['+', '-'], true)) {
            $sign = array_shift($this->tokens) === '-' ? -$sign : $sign;
        }
        $token = array_shift($this->tokens) ?? throw new InvalidArgumentException('The expression is not complete.');
        if (is_numeric($token)) {
            $value = (float) $token;
        } elseif ($token === '(') {
            $value = $this->calculateSum();
            $this->expect(')');
        } elseif (in_array($token, self::FUNCTIONS, true)) {
            $this->expect('(');
            $values = [$this->calculateSum()];
            while (($this->tokens[0] ?? '') === ',') {
                array_shift($this->tokens);
                $values[] = $this->calculateSum();
            }
            $this->expect(')');
            $value = match ($token) {
                'sum' => array_sum($values),
                'min' => min($values),
                'max' => max($values),
                'avg' => array_sum($values) / count($values),
                'abs' => abs($values[0]),
                'round' => round($values[0], (int) max(0, min(6, $values[1] ?? 0))),
            };
        } else {
            throw new InvalidArgumentException("Unexpected \"$token\".");
        }
        while (($this->tokens[0] ?? '') === '%') {
            array_shift($this->tokens);
            $value /= 100;
        }

        return $sign * $value;
    }

    private function expect(string $token): void
    {
        if (array_shift($this->tokens) !== $token) {
            throw new InvalidArgumentException("\"$token\" is missing.");
        }
    }
}

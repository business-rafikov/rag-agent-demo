<?php

declare(strict_types=1);

namespace App\Tools;

use App\Ai\ToolError;
use App\Ai\ToolResult;
use App\Enums\StepKind;
use App\Support\Calculator;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use InvalidArgumentException;

class Calculate extends BaseTool
{
    protected function getKind(): StepKind
    {
        return StepKind::Calculate;
    }

    public function schema(JsonSchema $schema): array
    {
        return ['expression' => $schema->string()->required()];
    }

    protected function getRules(): array
    {
        return ['expression' => 'required|string|max:' . config('demo.tools.calculation_chars')];
    }

    protected function run(array $input): ToolResult
    {
        try {
            $result = new Calculator()->calculate($input['expression']);
        } catch (InvalidArgumentException $e) {
            throw new ToolError($e->getMessage());
        }

        return new ToolResult(
            ['expression' => $input['expression'], 'result' => $result],
            $input['expression'] . ' = ' . $result,
        );
    }
}

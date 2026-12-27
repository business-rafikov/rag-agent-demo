<?php

declare(strict_types=1);

namespace App\Tools;

use App\Ai\Run;
use App\Ai\ToolError;
use App\Ai\ToolResult;
use App\Enums\StepKind;
use Illuminate\Support\Facades\Validator;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

/** Common behaviour of all tools: the input is checked, the step is logged and the output is limited. */
abstract class BaseTool implements Tool
{
    public function __construct(protected Run $run) {}

    abstract protected function getKind(): StepKind;

    /** Name as the AI model sees it. */
    public function name(): string
    {
        return $this->getKind()->value;
    }

    abstract protected function run(array $input): ToolResult;

    /** @return array<string, mixed> validation rules for the input */
    abstract protected function getRules(): array;

    public function description(): string
    {
        $prompts = require resource_path('prompts/tools.php');

        return strtr($prompts[$this->name()], [
            '{currency}' => config('company.currency'),
        ]);
    }

    public function handle(Request $request): string
    {
        // Models sometimes send null for values they leave out.
        $input = array_filter($request->all(), fn($v) => $v !== null && $v !== '' && $v !== []);
        ksort($input);

        return $this->run->runTool($this->getKind(), $input, function (array $input) {
            $validator = Validator::make($input, $this->getRules());
            if ($validator->fails()) {
                throw new ToolError('Wrong input: ' . implode(' ', $validator->errors()->all()));
            }

            return $this->run($validator->validated());
        });
    }
}

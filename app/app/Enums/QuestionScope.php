<?php

declare(strict_types=1);

namespace App\Enums;

/** What a question is about. The values are the words that the AI model replies: resources/prompts/scope.md. */
enum QuestionScope: string
{
    use HasValues;

    case Business = 'business';
    case Unrelated = 'unrelated';
}

<?php

declare(strict_types=1);

namespace App\Enums;

/** How a question to the agent ended. Used for answers, runs and questions that were not accepted. */
enum AnswerStatus: string
{
    use HasValues;

    case Running = 'running';
    case Complete = 'complete';
    case NotFound = 'not_found';
    case Incomplete = 'incomplete';
    /** No source of the answer could be verified. */
    case Unverified = 'unverified';
    case Refused = 'refused';
    case Failed = 'failed';
    /** The AI system is switched off or not set up. */
    case Off = 'off';
    /** The money is used up. */
    case Budget = 'budget';
    /** The question is too long, or there were too many questions. */
    case Limit = 'limit';
    /** An answer prepared during development, shown without an AI call. */
    case Saved = 'saved';

    /** Heading above an answer without sources. */
    public function getTitle(): ?string
    {
        return match ($this) {
            self::Failed, self::Budget, self::Off => 'No answer',
            self::Incomplete => 'Incomplete',
            default => null,
        };
    }

    /** Remark above the answer. */
    public function getNote(): ?string
    {
        return match ($this) {
            self::Incomplete => 'This answer is incomplete.',
            self::Unverified => 'No source of this answer could be verified. Do not rely on it.',
            self::Saved => 'Saved answer, prepared during development. No AI system was used now.',
            self::Budget, self::Off => 'No AI call was made.',
            default => null,
        };
    }

    /** True if the button "Record as finding" makes sense below such an answer. */
    public function canBeRecorded(): bool
    {
        return in_array($this, [self::Complete, self::Saved], true);
    }
}

<?php

namespace App\Modules\Competitions\Domain;

enum QuestionType: string
{
    case SingleChoice = 'single_choice';
    case TrueFalse = 'true_false';

    public const MAX_OPTIONS = 10;

    public function minOptions(): int
    {
        return 2;
    }

    public function maxOptions(): int
    {
        return $this === self::TrueFalse ? 2 : self::MAX_OPTIONS;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}

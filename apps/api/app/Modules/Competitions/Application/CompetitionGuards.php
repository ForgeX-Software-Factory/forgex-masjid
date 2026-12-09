<?php

namespace App\Modules\Competitions\Application;

use App\Models\Competition;
use App\Modules\Competitions\Domain\CompetitionStatus;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;

final class CompetitionGuards
{
    public static function assertNotArchived(Competition $competition): void
    {
        if ($competition->storedStatus() === CompetitionStatus::Archived) {
            throw new DomainRuleViolation('COMPETITION_ARCHIVED', 'Archived competitions are read-only.');
        }
    }

    /** Questions and answer keys are frozen once a competition is published. */
    public static function assertDraft(Competition $competition): void
    {
        self::assertNotArchived($competition);

        if ($competition->storedStatus() !== CompetitionStatus::Draft) {
            throw new DomainRuleViolation(
                'COMPETITION_LOCKED',
                'Questions can only be changed while the competition is a draft.',
            );
        }
    }
}

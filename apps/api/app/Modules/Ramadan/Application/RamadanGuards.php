<?php

namespace App\Modules\Ramadan\Application;

use App\Models\RamadanSeason;
use App\Modules\Ramadan\Domain\SeasonStatus;
use App\Modules\SharedKernel\Domain\DomainRuleViolation;

final class RamadanGuards
{
    /** Archived seasons are historical records and are never modified (ADR-010). */
    public static function assertNotArchived(RamadanSeason $season): void
    {
        if ($season->statusEnum() === SeasonStatus::Archived) {
            throw new DomainRuleViolation('SEASON_ARCHIVED', 'Archived seasons and their plans are read-only.');
        }
    }
}

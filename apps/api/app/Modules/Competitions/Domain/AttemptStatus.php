<?php

namespace App\Modules\Competitions\Domain;

enum AttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Voided = 'voided';
}

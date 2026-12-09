<?php

namespace App\Modules\Ramadan\Domain;

enum PlanStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}

<?php

namespace App\Modules\AccessControl\Domain;

enum MembershipStatus: string
{
    case Invited = 'invited';
    case Active = 'active';
    case Revoked = 'revoked';
}

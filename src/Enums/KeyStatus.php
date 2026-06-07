<?php

declare(strict_types=1);

namespace App\Enums;

enum KeyStatus: string
{
    case ACTIVE = 'active';
    case REVOKED = 'revoked';
    case EXPIRED = 'expired';
}

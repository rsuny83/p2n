<?php

namespace App\Enums;

enum IdentityStatus: string
{
    case Waiting = 'waiting';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
}

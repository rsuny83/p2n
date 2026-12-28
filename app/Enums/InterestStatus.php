<?php

namespace App\Enums;

/**
 * Where two members stand, seen by one of them.
 */
enum InterestStatus: string
{
    case None = 'none';
    case Sent = 'sent';
    case Received = 'received';
    case Mutual = 'mutual';
    /** The viewer said no. */
    case Declined = 'declined';
    /** The other person said no. */
    case NotAccepted = 'not_accepted';
    case Blocked = 'blocked';
}

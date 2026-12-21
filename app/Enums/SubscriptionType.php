<?php

namespace App\Enums;

/**
 * The membership models a subscription can be for (requirement 5.4).
 */
enum SubscriptionType: string
{
    case Personal = 'personal';
    case Group = 'group';
    case Organisation = 'organisation';
}

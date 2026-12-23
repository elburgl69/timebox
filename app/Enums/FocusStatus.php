<?php

namespace App\Enums;

/**
 * The statuses a focus item can have (requirement 2.2).
 */
enum FocusStatus: string
{
    case Open = 'open';
    case OnHold = 'on_hold';
    case AwaitingExternalInput = 'awaiting_external_input';
    case Closed = 'closed';
}

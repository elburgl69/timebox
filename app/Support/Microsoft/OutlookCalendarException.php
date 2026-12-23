<?php

namespace App\Support\Microsoft;

use RuntimeException;

/**
 * Outlook (Microsoft Graph) could not do what was asked. The message is translated and can be shown to the user.
 */
class OutlookCalendarException extends RuntimeException {}

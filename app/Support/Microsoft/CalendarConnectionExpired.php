<?php

namespace App\Support\Microsoft;

/**
 * The connection's refresh token no longer works (revoked, expired or the password changed):
 * the user has to connect their Outlook calendar again.
 */
class CalendarConnectionExpired extends OutlookCalendarException {}

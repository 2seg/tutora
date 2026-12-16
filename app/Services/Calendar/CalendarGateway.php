<?php

declare(strict_types=1);

namespace App\Services\Calendar;

use App\Data\Calendar\CalendarData;
use App\Data\Calendar\CalendarEventData;
use App\Data\Calendar\CreatedCalendarEventData;
use Illuminate\Support\Collection;

interface CalendarGateway
{
    public function getAuthorizationUrl(string $state): string;

    public function exchangeCodeForRefreshToken(string $authorizationCode): string;

    /** @return Collection<int, CalendarData> */
    public function getOwnedCalendars(string $refreshToken): Collection;

    public function createEvent(
        string $refreshToken,
        string $calendarId,
        CalendarEventData $calendarEvent,
    ): CreatedCalendarEventData;

    public function updateEvent(
        string $refreshToken,
        string $calendarId,
        string $eventId,
        CalendarEventData $calendarEvent,
    ): ?string;

    public function deleteEvent(string $refreshToken, string $calendarId, string $eventId): void;

    public function revokeAccess(string $refreshToken): void;
}

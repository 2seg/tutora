<?php

declare(strict_types=1);

namespace App\Services\Calendar;

use App\Data\Calendar\CalendarData;
use App\Data\Calendar\CalendarEventData;
use App\Data\Calendar\CreatedCalendarEventData;
use App\Models\GoogleAccount;
use Illuminate\Support\Collection;

interface CalendarGateway
{
    public function getAuthorizationUrl(string $state): string;

    public function exchangeCodeForRefreshToken(string $authorizationCode): string;

    /** @return Collection<int, CalendarData> */
    public function getOwnedCalendars(GoogleAccount $googleAccount): Collection;

    public function createEvent(
        GoogleAccount $googleAccount,
        string $calendarId,
        CalendarEventData $calendarEvent,
    ): CreatedCalendarEventData;

    public function revokeAccess(GoogleAccount $googleAccount): void;
}

<?php

declare(strict_types=1);

namespace App\Services\Calendar;

use App\Data\Calendar\CalendarData;
use App\Data\Calendar\CalendarEventData;
use App\Data\Calendar\CreatedCalendarEventData;
use App\Exceptions\CalendarConnectionFailed;
use Google\Client as GoogleClient;
use Google\Service\Calendar as GoogleCalendar;
use Google\Service\Calendar\CalendarListEntry;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Support\Collection;

final readonly class GoogleCalendarGateway implements CalendarGateway
{
    private const array SCOPES = [
        GoogleCalendar::CALENDAR_CALENDARLIST_READONLY,
        GoogleCalendar::CALENDAR_EVENTS_OWNED,
    ];

    private const array MISSING_EVENT_STATUS_CODES = [404, 410];

    public function __construct(
        private GoogleClient $client,
        private GoogleEventFactory $googleEventFactory,
    ) {}

    public function getAuthorizationUrl(string $state): string
    {
        $this->client->setAccessType('offline');
        $this->client->setPrompt('consent');
        $this->client->setState($state);

        return $this->client->createAuthUrl(self::SCOPES);
    }

    public function exchangeCodeForRefreshToken(string $authorizationCode): string
    {
        $token = $this->client->fetchAccessTokenWithAuthCode($authorizationCode);

        if (!isset($token['refresh_token']) || !$this->hasGrantedEveryScope($token)) {
            throw new CalendarConnectionFailed();
        }

        return $token['refresh_token'];
    }

    public function getOwnedCalendars(string $refreshToken): Collection
    {
        $calendarList = $this->getCalendarServiceFor($refreshToken)
            ->calendarList
            ->listCalendarList(['minAccessRole' => 'owner', 'maxResults' => 250]);

        return new Collection($calendarList->getItems())->map(
            fn(CalendarListEntry $calendar) => new CalendarData($calendar->getId(), $calendar->getSummary()),
        );
    }

    public function createEvent(
        string $refreshToken,
        string $calendarId,
        CalendarEventData $calendarEvent,
    ): CreatedCalendarEventData {
        $createdEvent = $this->getCalendarServiceFor($refreshToken)->events->insert(
            $calendarId,
            $this->googleEventFactory->make($calendarEvent),
            ['conferenceDataVersion' => 1, 'sendUpdates' => 'none'],
        );

        return new CreatedCalendarEventData($createdEvent->getId(), $createdEvent->getHangoutLink());
    }

    public function updateEvent(
        string $refreshToken,
        string $calendarId,
        string $eventId,
        CalendarEventData $calendarEvent,
    ): ?string {
        $calendarService = $this->getCalendarServiceFor($refreshToken);

        try {
            $updatedEvent = $calendarService->events->patch(
                $calendarId,
                $eventId,
                $this->googleEventFactory->make($calendarEvent),
                ['conferenceDataVersion' => 1, 'sendUpdates' => 'none'],
            );
        } catch (GoogleServiceException $exception) {
            if ($this->isMissingEvent($exception)) {
                return null;
            }

            throw $exception;
        }

        return $updatedEvent->getHangoutLink();
    }

    public function deleteEvent(string $refreshToken, string $calendarId, string $eventId): void
    {
        $calendarService = $this->getCalendarServiceFor($refreshToken);

        try {
            $calendarService->events->delete($calendarId, $eventId, ['sendUpdates' => 'none']);
        } catch (GoogleServiceException $exception) {
            if (!$this->isMissingEvent($exception)) {
                throw $exception;
            }
        }
    }

    public function revokeAccess(string $refreshToken): void
    {
        $this->client->revokeToken($refreshToken);
    }

    /** @param array<string, mixed> $token */
    private function hasGrantedEveryScope(array $token): bool
    {
        return array_diff(self::SCOPES, explode(' ', $token['scope'] ?? '')) === [];
    }

    private function isMissingEvent(GoogleServiceException $exception): bool
    {
        return in_array($exception->getCode(), self::MISSING_EVENT_STATUS_CODES, true);
    }

    private function getCalendarServiceFor(string $refreshToken): GoogleCalendar
    {
        $token = $this->client->fetchAccessTokenWithRefreshToken($refreshToken);

        if (!isset($token['access_token'])) {
            throw new CalendarConnectionFailed();
        }

        return new GoogleCalendar($this->client);
    }
}

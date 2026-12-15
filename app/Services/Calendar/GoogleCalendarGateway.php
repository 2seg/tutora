<?php

declare(strict_types=1);

namespace App\Services\Calendar;

use App\Data\Calendar\CalendarData;
use App\Data\Calendar\CalendarEventData;
use App\Data\Calendar\CreatedCalendarEventData;
use App\Exceptions\CalendarConnectionFailed;
use App\Models\GoogleAccount;
use Google\Client as GoogleClient;
use Google\Service\Calendar as GoogleCalendar;
use Google\Service\Calendar\CalendarListEntry;
use Google\Service\Calendar\Event as GoogleEvent;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final readonly class GoogleCalendarGateway implements CalendarGateway
{
    private const array SCOPES = [
        GoogleCalendar::CALENDAR_CALENDARLIST_READONLY,
        GoogleCalendar::CALENDAR_EVENTS_OWNED,
    ];

    public function __construct(private GoogleClient $client) {}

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

    public function getOwnedCalendars(GoogleAccount $googleAccount): Collection
    {
        $calendarList = $this->getCalendarServiceFor($googleAccount)
            ->calendarList
            ->listCalendarList(['minAccessRole' => 'owner', 'maxResults' => 250]);

        return new Collection($calendarList->getItems())->map(
            fn(CalendarListEntry $calendar) => new CalendarData($calendar->getId(), $calendar->getSummary()),
        );
    }

    public function createEvent(
        GoogleAccount $googleAccount,
        string $calendarId,
        CalendarEventData $calendarEvent,
    ): CreatedCalendarEventData {
        $createdEvent = $this->getCalendarServiceFor($googleAccount)->events->insert(
            $calendarId,
            $this->toGoogleEvent($calendarEvent),
            ['conferenceDataVersion' => 1, 'sendUpdates' => 'none'],
        );

        return new CreatedCalendarEventData($createdEvent->getId(), $createdEvent->getHangoutLink());
    }

    public function revokeAccess(GoogleAccount $googleAccount): void
    {
        $this->client->revokeToken($googleAccount->refresh_token);
    }

    /** @param array<string, mixed> $token */
    private function hasGrantedEveryScope(array $token): bool
    {
        return array_diff(self::SCOPES, explode(' ', $token['scope'] ?? '')) === [];
    }

    private function getCalendarServiceFor(GoogleAccount $googleAccount): GoogleCalendar
    {
        $token = $this->client->fetchAccessTokenWithRefreshToken($googleAccount->refresh_token);

        if (!isset($token['access_token'])) {
            throw new CalendarConnectionFailed();
        }

        return new GoogleCalendar($this->client);
    }

    private function toGoogleEvent(CalendarEventData $calendarEvent): GoogleEvent
    {
        return new GoogleEvent([
            'summary' => $calendarEvent->title,
            'description' => $calendarEvent->description,
            'colorId' => $calendarEvent->color->value,
            'start' => ['dateTime' => $calendarEvent->startsAt->utc()->toRfc3339String()],
            'end' => ['dateTime' => $calendarEvent->endsAt->utc()->toRfc3339String()],
            'attendees' => $calendarEvent->attendeeEmail === null ? [] : [['email' => $calendarEvent->attendeeEmail]],
            ...($calendarEvent->withMeeting ? ['conferenceData' => $this->buildMeetingRequest()] : []),
        ]);
    }

    /** @return array{createRequest: array{requestId: string, conferenceSolutionKey: array{type: string}}} */
    private function buildMeetingRequest(): array
    {
        return [
            'createRequest' => [
                'requestId' => Str::uuid()->toString(),
                'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
            ],
        ];
    }
}

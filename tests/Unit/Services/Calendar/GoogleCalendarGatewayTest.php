<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calendar;

use App\Data\Calendar\CalendarData;
use App\Data\Calendar\CalendarEventData;
use App\Data\Calendar\CreatedCalendarEventData;
use App\Enums\LessonStatus;
use App\Exceptions\CalendarConnectionFailed;
use App\Services\Calendar\GoogleCalendarGateway;
use App\Services\Calendar\GoogleEventFactory;
use Carbon\CarbonImmutable;
use Google\Client as GoogleClient;
use Google\Service\Exception as GoogleServiceException;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Tests\Unit\UnitTestCase;

final class GoogleCalendarGatewayTest extends UnitTestCase
{
    private const string CALENDAR_LIST_SCOPE = 'https://www.googleapis.com/auth/calendar.calendarlist.readonly';
    private const string OWNED_EVENTS_SCOPE = 'https://www.googleapis.com/auth/calendar.events.owned';

    private readonly MockHandler $googleResponses;
    private readonly GoogleCalendarGateway $gateway;

    /** @var array<int, array{request: RequestInterface, response: ResponseInterface|null, error: mixed, options: array<array-key, mixed>}> */
    private array $sentRequests = [];

    protected function setUp(): void
    {
        $this->googleResponses = new MockHandler();
        $handlerStack = HandlerStack::create($this->googleResponses);
        $handlerStack->push(Middleware::history($this->sentRequests));

        $client = new GoogleClient([
            'client_id' => 'client-id',
            'client_secret' => 'client-secret',
            'redirect_uri' => 'http://localhost/auth/google/callback',
        ]);
        $client->setHttpClient(new HttpClient(['handler' => $handlerStack, 'http_errors' => false]));

        $this->gateway = new GoogleCalendarGateway($client, new GoogleEventFactory());
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function incompleteTokens(): iterable
    {
        yield 'error from Google' => [['error' => 'invalid_grant']];
        yield 'no refresh token' => [[
            'access_token' => 'access-token',
            'scope' => self::CALENDAR_LIST_SCOPE . ' ' . self::OWNED_EVENTS_SCOPE,
        ]];
        yield 'calendar list permission refused' => [[
            'access_token' => 'access-token',
            'refresh_token' => 'refresh-token',
            'scope' => self::OWNED_EVENTS_SCOPE,
        ]];
        yield 'events permission refused' => [[
            'access_token' => 'access-token',
            'refresh_token' => 'refresh-token',
            'scope' => self::CALENDAR_LIST_SCOPE,
        ]];
    }

    /** @return iterable<string, array{int}> */
    public static function missingEventStatusCodes(): iterable
    {
        yield 'not found' => [404];
        yield 'gone' => [410];
    }

    public function testItBuildsTheAuthorizationUrl(): void
    {
        // Arrange
        $expected = [
            'access_type' => 'offline',
            'prompt' => 'consent',
            'redirect_uri' => 'http://localhost/auth/google/callback',
            'response_type' => 'code',
            'scope' => self::CALENDAR_LIST_SCOPE . ' ' . self::OWNED_EVENTS_SCOPE,
            'state' => 'random-state',
        ];

        // Act
        $actual = $this->gateway->getAuthorizationUrl('random-state');

        // Assert
        parse_str((string) parse_url($actual, PHP_URL_QUERY), $query);
        $this->assertSame('accounts.google.com', parse_url($actual, PHP_URL_HOST));
        $this->assertEquals($expected, array_intersect_key($query, $expected));
    }

    public function testItExchangesTheCodeForARefreshToken(): void
    {
        // Arrange
        $this->willRespond([
            'access_token' => 'access-token',
            'refresh_token' => 'refresh-token',
            'scope' => self::CALENDAR_LIST_SCOPE . ' ' . self::OWNED_EVENTS_SCOPE,
        ]);

        // Act
        $actual = $this->gateway->exchangeCodeForRefreshToken('authorization-code');

        // Assert
        $this->assertSame('refresh-token', $actual);
    }

    /** @param array<string, string> $token */
    #[DataProvider('incompleteTokens')]
    public function testItFailsToExchangeTheCodeWhenTheTokenIsIncomplete(array $token): void
    {
        // Assert
        $this->expectException(CalendarConnectionFailed::class);

        // Arrange
        $this->willRespond($token);

        // Act
        $this->gateway->exchangeCodeForRefreshToken('authorization-code');
    }

    public function testItRetrievesTheOwnedCalendars(): void
    {
        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['items' => [
            ['id' => 'teacher@example.com', 'summary' => 'Personal'],
            ['id' => 'lessons@group.calendar.google.com', 'summary' => 'Lessons'],
        ]]);
        $expected = [
            new CalendarData('teacher@example.com', 'Personal'),
            new CalendarData('lessons@group.calendar.google.com', 'Lessons'),
        ];

        // Act
        $actual = $this->gateway->getOwnedCalendars('refresh-token');

        // Assert
        $this->assertEquals($expected, $actual->all());
        $this->assertStringContainsString('minAccessRole=owner', $this->lastRequest()->getUri()->getQuery());
    }

    public function testItFailsToRetrieveCalendarsWhenTheAccessHasExpired(): void
    {
        // Assert
        $this->expectException(CalendarConnectionFailed::class);

        // Arrange
        $this->willRespond(['error' => 'invalid_grant'], 400);

        // Act
        $this->gateway->getOwnedCalendars('refresh-token');
    }

    public function testItCreatesAnEventWithoutMeeting(): void
    {
        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['id' => 'google-event-id']);
        $calendarEvent = $this->makeCalendarEvent(attendeeEmail: 'student@example.com', withMeeting: false);
        $expected = [
            'summary' => 'English lesson',
            'description' => 'Lesson details',
            'colorId' => '3',
            'start' => ['dateTime' => '2026-12-16T09:00:00+00:00'],
            'end' => ['dateTime' => '2026-12-16T10:00:00+00:00'],
            'attendees' => [['email' => 'student@example.com']],
        ];

        // Act
        $actual = $this->gateway->createEvent('refresh-token', 'lessons-calendar', $calendarEvent);

        // Assert
        $this->assertEquals(new CreatedCalendarEventData('google-event-id', null), $actual);
        $this->assertSame('POST', $this->lastRequest()->getMethod());
        $this->assertSame('/calendar/v3/calendars/lessons-calendar/events', $this->lastRequest()->getUri()->getPath());
        $this->assertEquals($expected, $this->lastRequestBody());
    }

    public function testItCreatesAnEventWithoutNotifyingAttendees(): void
    {
        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['id' => 'google-event-id']);

        // Act
        $this->gateway->createEvent('refresh-token', 'lessons-calendar', $this->makeCalendarEvent());

        // Assert
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame('none', $query['sendUpdates']);
        $this->assertSame('1', $query['conferenceDataVersion']);
    }

    public function testItCreatesAnEventWithoutAttendeeWhenThereIsNoEmail(): void
    {
        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['id' => 'google-event-id']);

        // Act
        $this->gateway->createEvent(
            'refresh-token',
            'lessons-calendar',
            $this->makeCalendarEvent(attendeeEmail: null),
        );

        // Assert
        $this->assertSame([], $this->lastRequestBody()['attendees'] ?? []);
    }

    public function testItCreatesAnEventWithAMeeting(): void
    {
        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['id' => 'google-event-id', 'hangoutLink' => 'https://meet.google.com/abc-defg-hij']);

        // Act
        $actual = $this->gateway->createEvent(
            'refresh-token',
            'lessons-calendar',
            $this->makeCalendarEvent(withMeeting: true),
        );

        // Assert
        $expected = new CreatedCalendarEventData('google-event-id', 'https://meet.google.com/abc-defg-hij');
        $conferenceRequest = $this->lastRequestBody()['conferenceData']['createRequest'];
        $this->assertEquals($expected, $actual);
        $this->assertSame(['type' => 'hangoutsMeet'], $conferenceRequest['conferenceSolutionKey']);
        $this->assertNotEmpty($conferenceRequest['requestId']);
    }

    public function testItFailsToCreateAnEventWhenTheAccessHasExpired(): void
    {
        // Assert
        $this->expectException(CalendarConnectionFailed::class);

        // Arrange
        $this->willRespond(['error' => 'invalid_grant'], 400);

        // Act
        $this->gateway->createEvent('refresh-token', 'lessons-calendar', $this->makeCalendarEvent());
    }

    public function testItUpdatesAnEvent(): void
    {
        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['id' => 'google-event-id']);
        $expected = [
            'summary' => 'English lesson',
            'description' => 'Lesson details',
            'colorId' => '3',
            'start' => ['dateTime' => '2026-12-16T09:00:00+00:00'],
            'end' => ['dateTime' => '2026-12-16T10:00:00+00:00'],
            'attendees' => [['email' => 'student@example.com']],
        ];

        // Act
        $this->updateEvent($this->makeCalendarEvent());

        // Assert
        $this->assertSame('PATCH', $this->lastRequest()->getMethod());
        $this->assertSame(
            '/calendar/v3/calendars/lessons-calendar/events/google-event-id',
            $this->lastRequest()->getUri()->getPath(),
        );
        $this->assertEquals($expected, $this->lastRequestBody());
    }

    public function testItUpdatesAnEventWithoutNotifyingAttendees(): void
    {
        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['id' => 'google-event-id']);

        // Act
        $this->updateEvent($this->makeCalendarEvent());

        // Assert
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        $this->assertSame('none', $query['sendUpdates']);
        $this->assertSame('1', $query['conferenceDataVersion']);
    }

    public function testItReturnsTheMeetingUrlOfTheUpdatedEvent(): void
    {
        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['id' => 'google-event-id', 'hangoutLink' => 'https://meet.google.com/abc-defg-hij']);

        // Act
        $actual = $this->updateEvent($this->makeCalendarEvent(withMeeting: true));

        // Assert
        $this->assertSame('https://meet.google.com/abc-defg-hij', $actual);
    }

    #[DataProvider('missingEventStatusCodes')]
    public function testItIgnoresTheUpdateOfAnEventThatNoLongerExists(int $status): void
    {
        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['error' => ['code' => $status]], $status);

        // Act
        $actual = $this->updateEvent($this->makeCalendarEvent());

        // Assert
        $this->assertNull($actual);
    }

    public function testItFailsToUpdateAnEventWhenGoogleRejectsIt(): void
    {
        // Assert
        $this->expectException(GoogleServiceException::class);

        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['error' => ['code' => 403]], 403);

        // Act
        $this->updateEvent($this->makeCalendarEvent());
    }

    public function testItFailsToUpdateAnEventWhenTheAccessHasExpired(): void
    {
        // Assert
        $this->expectException(CalendarConnectionFailed::class);

        // Arrange
        $this->willRespond(['error' => 'invalid_grant'], 400);

        // Act
        $this->updateEvent($this->makeCalendarEvent());
    }

    public function testItDeletesAnEventWithoutNotifyingAttendees(): void
    {
        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond([], 204);

        // Act
        $this->deleteEvent();

        // Assert
        $this->assertSame('DELETE', $this->lastRequest()->getMethod());
        $this->assertSame(
            '/calendar/v3/calendars/lessons-calendar/events/google-event-id',
            $this->lastRequest()->getUri()->getPath(),
        );
        $this->assertSame('sendUpdates=none', $this->lastRequest()->getUri()->getQuery());
    }

    #[DataProvider('missingEventStatusCodes')]
    public function testItIgnoresTheDeletionOfAnEventThatNoLongerExists(int $status): void
    {
        // Assert
        $this->expectNotToPerformAssertions();

        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['error' => ['code' => $status]], $status);

        // Act
        $this->deleteEvent();
    }

    public function testItFailsToDeleteAnEventWhenGoogleRejectsIt(): void
    {
        // Assert
        $this->expectException(GoogleServiceException::class);

        // Arrange
        $this->willRespond(['access_token' => 'access-token', 'expires_in' => 3600]);
        $this->willRespond(['error' => ['code' => 403]], 403);

        // Act
        $this->deleteEvent();
    }

    public function testItFailsToDeleteAnEventWhenTheAccessHasExpired(): void
    {
        // Assert
        $this->expectException(CalendarConnectionFailed::class);

        // Arrange
        $this->willRespond(['error' => 'invalid_grant'], 400);

        // Act
        $this->deleteEvent();
    }

    public function testItRevokesTheRefreshToken(): void
    {
        // Arrange
        $this->willRespond([]);

        // Act
        $this->gateway->revokeAccess('refresh-token');

        // Assert
        $this->assertSame('https://oauth2.googleapis.com/revoke', (string) $this->lastRequest()->getUri());
        $this->assertSame('token=refresh-token', (string) $this->lastRequest()->getBody());
    }

    /** @param array<string, mixed> $body */
    private function willRespond(array $body, int $status = 200): void
    {
        $this->googleResponses->append(
            new Response($status, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR)),
        );
    }

    private function updateEvent(CalendarEventData $calendarEvent): ?string
    {
        return $this->gateway->updateEvent('refresh-token', 'lessons-calendar', 'google-event-id', $calendarEvent);
    }

    private function deleteEvent(): void
    {
        $this->gateway->deleteEvent('refresh-token', 'lessons-calendar', 'google-event-id');
    }

    private function makeCalendarEvent(
        ?string $attendeeEmail = 'student@example.com',
        bool $withMeeting = false,
    ): CalendarEventData {
        return new CalendarEventData(
            title: 'English lesson',
            startsAt: CarbonImmutable::parse('2026-12-16 10:00:00', 'Europe/Paris'),
            endsAt: CarbonImmutable::parse('2026-12-16 11:00:00', 'Europe/Paris'),
            description: 'Lesson details',
            attendeeEmail: $attendeeEmail,
            status: LessonStatus::Requested,
            withMeeting: $withMeeting,
        );
    }

    /** @return array<string, mixed> */
    private function lastRequestBody(): array
    {
        return json_decode((string) $this->lastRequest()->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function lastRequest(): RequestInterface
    {
        return $this->sentRequests[array_key_last($this->sentRequests)]['request'];
    }
}

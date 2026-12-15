<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calendar;

use App\Data\Calendar\CalendarData;
use App\Data\Calendar\CalendarEventData;
use App\Data\Calendar\CreatedCalendarEventData;
use App\Enums\CalendarEventColor;
use App\Exceptions\CalendarConnectionFailed;
use App\Models\GoogleAccount;
use App\Services\Calendar\GoogleCalendarGateway;
use Carbon\CarbonImmutable;
use Google\Client as GoogleClient;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Encryption\Encrypter;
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

        $this->gateway = new GoogleCalendarGateway($client);
    }

    protected function tearDown(): void
    {
        GoogleAccount::encryptUsing(null);

        parent::tearDown();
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
        $actual = $this->gateway->getOwnedCalendars($this->makeGoogleAccount());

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
        $this->gateway->getOwnedCalendars($this->makeGoogleAccount());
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
        $actual = $this->gateway->createEvent($this->makeGoogleAccount(), 'lessons-calendar', $calendarEvent);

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
        $this->gateway->createEvent($this->makeGoogleAccount(), 'lessons-calendar', $this->makeCalendarEvent());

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
            $this->makeGoogleAccount(),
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
            $this->makeGoogleAccount(),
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
        $this->gateway->createEvent($this->makeGoogleAccount(), 'lessons-calendar', $this->makeCalendarEvent());
    }

    public function testItRevokesTheRefreshToken(): void
    {
        // Arrange
        $this->willRespond([]);

        // Act
        $this->gateway->revokeAccess($this->makeGoogleAccount());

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

    private function makeGoogleAccount(): GoogleAccount
    {
        $encrypter = new Encrypter(str_repeat('a', 16));
        GoogleAccount::encryptUsing($encrypter);

        return new GoogleAccount()->setRawAttributes([
            'refresh_token' => $encrypter->encryptString('refresh-token'),
        ]);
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
            color: CalendarEventColor::Grape,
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

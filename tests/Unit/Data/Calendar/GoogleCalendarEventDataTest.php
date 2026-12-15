<?php

declare(strict_types=1);

namespace Tests\Unit\Data\Calendar;

use App\Data\Calendar\GoogleCalendarEventData;
use App\Enums\GoogleCalendarEventColor;
use Carbon\CarbonImmutable;
use Tests\Unit\UnitTestCase;

final class GoogleCalendarEventDataTest extends UnitTestCase
{
    public function testItConvertsToAGoogleEventPayload(): void
    {
        // Arrange
        $expected = [
            'summary' => 'English lesson',
            'description' => 'Lesson details',
            'colorId' => '3',
            'start' => ['dateTime' => '2026-12-16T09:00:00+00:00'],
            'end' => ['dateTime' => '2026-12-16T10:00:00+00:00'],
            'attendees' => [['email' => 'student@example.com']],
        ];

        // Act
        $actual = $this->makeCalendarEvent()->toArray();

        // Assert
        $this->assertSame($expected, $actual);
    }

    public function testItHasNoAttendeeWithoutEmail(): void
    {
        // Act
        $actual = $this->makeCalendarEvent(attendeeEmail: null)->toArray();

        // Assert
        $this->assertSame([], $actual['attendees']);
    }

    public function testItRequestsAGoogleMeetWhenAMeetingIsNeeded(): void
    {
        // Act
        $actual = $this->makeCalendarEvent(withMeeting: true)->toArray();

        // Assert
        $meetingRequest = $actual['conferenceData']['createRequest'];
        $this->assertSame(['type' => 'hangoutsMeet'], $meetingRequest['conferenceSolutionKey']);
        $this->assertNotEmpty($meetingRequest['requestId']);
    }

    private function makeCalendarEvent(
        ?string $attendeeEmail = 'student@example.com',
        bool $withMeeting = false,
    ): GoogleCalendarEventData {
        return new GoogleCalendarEventData(
            title: 'English lesson',
            startsAt: CarbonImmutable::parse('2026-12-16 10:00:00', 'Europe/Paris'),
            endsAt: CarbonImmutable::parse('2026-12-16 11:00:00', 'Europe/Paris'),
            description: 'Lesson details',
            attendeeEmail: $attendeeEmail,
            color: GoogleCalendarEventColor::Grape,
            withMeeting: $withMeeting,
        );
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Data\Calendar;

use App\Data\Calendar\CalendarEventData;
use App\Enums\CalendarEventColor;
use Carbon\CarbonImmutable;
use Tests\Unit\UnitTestCase;

final class CalendarEventDataTest extends UnitTestCase
{
    public function testItConvertsToAGoogleEvent(): void
    {
        // Act
        $actual = $this->makeCalendarEvent()->toGoogleEvent();

        // Assert
        $this->assertSame('English lesson', $actual->getSummary());
        $this->assertSame('Lesson details', $actual->getDescription());
        $this->assertSame('3', $actual->getColorId());
        $this->assertSame('2026-12-16T09:00:00+00:00', $actual->getStart()->getDateTime());
        $this->assertSame('2026-12-16T10:00:00+00:00', $actual->getEnd()->getDateTime());
        $this->assertCount(1, $actual->getAttendees());
        $this->assertSame('student@example.com', $actual->getAttendees()[0]->getEmail());
        $this->assertObjectNotHasProperty('conferenceData', $actual->toSimpleObject());
    }

    public function testItConvertsToAGoogleEventWithoutAttendee(): void
    {
        // Act
        $actual = $this->makeCalendarEvent(attendeeEmail: null)->toGoogleEvent();

        // Assert
        $this->assertSame([], $actual->getAttendees());
    }

    public function testItConvertsToAGoogleEventWithAMeeting(): void
    {
        // Act
        $actual = $this->makeCalendarEvent(withMeeting: true)->toGoogleEvent();

        // Assert
        $meetingRequest = $actual->getConferenceData()->getCreateRequest();
        $this->assertSame('hangoutsMeet', $meetingRequest->getConferenceSolutionKey()->getType());
        $this->assertNotEmpty($meetingRequest->getRequestId());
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
}

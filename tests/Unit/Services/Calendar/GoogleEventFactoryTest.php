<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Calendar;

use App\Data\Calendar\CalendarEventData;
use App\Enums\LessonStatus;
use App\Services\Calendar\GoogleEventFactory;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Unit\UnitTestCase;

final class GoogleEventFactoryTest extends UnitTestCase
{
    private readonly GoogleEventFactory $googleEventFactory;

    protected function setUp(): void
    {
        $this->googleEventFactory = new GoogleEventFactory();
    }

    /** @return iterable<string, array{LessonStatus, string|null}> */
    public static function statusColors(): iterable
    {
        yield 'requested in grape' => [LessonStatus::Requested, '3'];
        yield 'planned in flamingo' => [LessonStatus::Planned, '4'];
        yield 'cancelled without color' => [LessonStatus::Cancelled, null];
    }

    public function testItCopiesTheEventDetails(): void
    {
        // Act
        $actual = $this->googleEventFactory->make($this->makeCalendarEvent());

        // Assert
        $this->assertSame('English lesson', $actual->getSummary());
        $this->assertSame('Lesson details', $actual->getDescription());
        $this->assertSame('2026-12-16T09:00:00+00:00', $actual->getStart()->getDateTime());
        $this->assertSame('2026-12-16T10:00:00+00:00', $actual->getEnd()->getDateTime());
        $this->assertObjectNotHasProperty('conferenceData', $actual->toSimpleObject());
    }

    #[DataProvider('statusColors')]
    public function testItPicksTheColorFromTheLessonStatus(LessonStatus $status, ?string $expected): void
    {
        // Act
        $actual = $this->googleEventFactory->make($this->makeCalendarEvent(status: $status));

        // Assert
        $this->assertSame($expected, $actual->getColorId());
    }

    public function testItInvitesTheAttendee(): void
    {
        // Act
        $actual = $this->googleEventFactory->make($this->makeCalendarEvent(attendeeEmail: 'student@example.com'));

        // Assert
        $this->assertCount(1, $actual->getAttendees());
        $this->assertSame('student@example.com', $actual->getAttendees()[0]->getEmail());
    }

    public function testItHasNoAttendeeWithoutEmail(): void
    {
        // Act
        $actual = $this->googleEventFactory->make($this->makeCalendarEvent(attendeeEmail: null));

        // Assert
        $this->assertSame([], $actual->getAttendees());
    }

    public function testItRequestsAGoogleMeetWhenAMeetingIsNeeded(): void
    {
        // Act
        $actual = $this->googleEventFactory->make($this->makeCalendarEvent(withMeeting: true));

        // Assert
        $meetingRequest = $actual->getConferenceData()->getCreateRequest();
        $this->assertSame('hangoutsMeet', $meetingRequest->getConferenceSolutionKey()->getType());
        $this->assertNotEmpty($meetingRequest->getRequestId());
    }

    private function makeCalendarEvent(
        ?string $attendeeEmail = 'student@example.com',
        LessonStatus $status = LessonStatus::Requested,
        bool $withMeeting = false,
    ): CalendarEventData {
        return new CalendarEventData(
            title: 'English lesson',
            startsAt: CarbonImmutable::parse('2026-12-16 10:00:00', 'Europe/Paris'),
            endsAt: CarbonImmutable::parse('2026-12-16 11:00:00', 'Europe/Paris'),
            description: 'Lesson details',
            attendeeEmail: $attendeeEmail,
            status: $status,
            withMeeting: $withMeeting,
        );
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Calendar;

use App\Enums\LessonStatus;
use App\Models\Event;
use App\Models\Student;
use App\Models\User;
use App\Services\Calendar\CalendarEventDataFactory;
use Tests\Feature\FeatureTestCase;

final class CalendarEventDataFactoryTest extends FeatureTestCase
{
    private readonly CalendarEventDataFactory $calendarEventDataFactory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calendarEventDataFactory = $this->app->make(CalendarEventDataFactory::class);
    }

    public function testItCopiesTheLessonTitleAndTimes(): void
    {
        // Arrange
        $event = $this->makeLessonEvent(['title' => 'Conversation practice']);

        // Act
        $actual = $this->calendarEventDataFactory->make($event, $event->getLessonOrFail());

        // Assert
        $this->assertSame('Conversation practice', $actual->title);
        $this->assertTrue($actual->startsAt->equalTo('2026-12-16 09:00:00'));
        $this->assertTrue($actual->endsAt->equalTo('2026-12-16 10:00:00'));
        $this->assertSame(LessonStatus::Requested, $actual->status);
    }

    public function testItInvitesTheStudentEmail(): void
    {
        // Arrange
        $event = $this->makeLessonEvent(studentEmail: 'student@example.com');

        // Act
        $actual = $this->calendarEventDataFactory->make($event, $event->getLessonOrFail());

        // Assert
        $this->assertSame('student@example.com', $actual->attendeeEmail);
    }

    public function testItHasNoAttendeeWhenTheStudentHasNoEmail(): void
    {
        // Arrange
        $event = $this->makeLessonEvent(studentEmail: null);

        // Act
        $actual = $this->calendarEventDataFactory->make($event, $event->getLessonOrFail());

        // Assert
        $this->assertNull($actual->attendeeEmail);
        $this->assertStringNotContainsString('Email:', $actual->description);
    }

    public function testItDescribesTheLessonWithALinkToTutora(): void
    {
        // Arrange
        $event = $this->makeLessonEvent(studentEmail: 'student@example.com');
        $expected = implode("\n", [
            "Open in Tutora: http://localhost/teacher/calendar?week=2026-12-16&event={$event->id}",
            '',
            'Student: Ada Lovelace',
            'Email: student@example.com',
            'Phone: +33 6 12 34 56 78',
            'Status: Requested',
        ]);

        // Act
        $actual = $this->calendarEventDataFactory->make($event, $event->getLessonOrFail());

        // Assert
        $this->assertSame($expected, $actual->description);
    }

    public function testItLinksToTheLessonDateInTheTeacherTimezone(): void
    {
        // Arrange
        $event = $this->makeLessonEvent(
            startsAt: '2026-12-16 23:30:00',
            endsAt: '2026-12-17 00:30:00',
            teacherTimezone: 'Europe/Paris',
        );

        // Act
        $actual = $this->calendarEventDataFactory->make($event, $event->getLessonOrFail());

        // Assert
        $this->assertStringContainsString('week=2026-12-17', $actual->description);
    }

    public function testItAsksForAMeetingWhenAPlannedLessonHasNone(): void
    {
        // Arrange
        $event = $this->makeLessonEvent(['status' => LessonStatus::Planned, 'meeting_url' => null]);

        // Act
        $actual = $this->calendarEventDataFactory->make($event, $event->getLessonOrFail());

        // Assert
        $this->assertTrue($actual->withMeeting);
    }

    public function testItDoesNotAskForAMeetingWhenAPlannedLessonAlreadyHasOne(): void
    {
        // Arrange
        $event = $this->makeLessonEvent([
            'status' => LessonStatus::Planned,
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
        ]);

        // Act
        $actual = $this->calendarEventDataFactory->make($event, $event->getLessonOrFail());

        // Assert
        $this->assertFalse($actual->withMeeting);
    }

    public function testItDoesNotAskForAMeetingWhenTheLessonIsRequested(): void
    {
        // Arrange
        $event = $this->makeLessonEvent(['status' => LessonStatus::Requested, 'meeting_url' => null]);

        // Act
        $actual = $this->calendarEventDataFactory->make($event, $event->getLessonOrFail());

        // Assert
        $this->assertFalse($actual->withMeeting);
    }

    /** @param array<string, mixed> $lessonAttributes */
    private function makeLessonEvent(
        array $lessonAttributes = [],
        ?string $studentEmail = 'student@example.com',
        string $startsAt = '2026-12-16 09:00:00',
        string $endsAt = '2026-12-16 10:00:00',
        string $teacherTimezone = 'UTC',
    ): Event {
        $user = User::factory()->createOne(['timezone' => $teacherTimezone]);
        $student = Student::factory()->createOne([
            'user_id' => $user->id,
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => $studentEmail,
            'phone' => '+33 6 12 34 56 78',
        ]);
        return Event::factory()
            ->hasLesson([
                'student_id' => $student->id,
                'status' => LessonStatus::Requested,
                ...$lessonAttributes,
            ])
            ->createOne([
                'user_id' => $user->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);
    }
}

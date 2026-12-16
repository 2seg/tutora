<?php

declare(strict_types=1);

namespace Tests\Feature\Repositories\Event;

use App\Data\Calendar\CreatedCalendarEventData;
use App\Data\Event\CreateEventData;
use App\Data\Event\CreateLessonData;
use App\Data\Event\UpdateEventData;
use App\Enums\EventType;
use App\Enums\LessonStatus;
use App\Models\Event;
use App\Models\Student;
use App\Models\User;
use App\Repositories\Event\EloquentEventRepository;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Tests\Feature\FeatureTestCase;

final class EloquentEventRepositoryTest extends FeatureTestCase
{
    private readonly EloquentEventRepository $eventRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->eventRepository = new EloquentEventRepository();
    }

    public function testItDoesNotRetrieveEventsFromAnotherUser(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $user2 = User::factory()->createOne();
        $event = Event::factory()->createOne([
            'user_id' => $user2->id,
            'starts_at' => '2026-11-24 10:00:00',
            'ends_at' => '2026-11-24 11:00:00',
        ]);

        // Act
        $actual = $this->eventRepository->getFromUserBetween(
            $user,
            CarbonImmutable::parse('2026-11-23 00:00:00'),
            CarbonImmutable::parse('2026-11-30 00:00:00'),
        );

        // Assert
        $this->assertCount(0, $actual);
        $this->assertFalse($actual->contains($event));
    }

    public function testItRetrievesEventsFromUserOverlappingTheRange(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $inside = Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-24 10:00:00',
            'ends_at' => '2026-11-24 11:00:00',
        ]);
        $startingBefore = Event::factory()->timeOff()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-22 22:00:00',
            'ends_at' => '2026-11-23 02:00:00',
        ]);
        $endingAfter = Event::factory()->timeOff()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-29 22:00:00',
            'ends_at' => '2026-11-30 02:00:00',
        ]);

        // Act
        $actual = $this->eventRepository->getFromUserBetween(
            $user,
            CarbonImmutable::parse('2026-11-23 00:00:00'),
            CarbonImmutable::parse('2026-11-30 00:00:00'),
        );

        // Assert
        $this->assertEqualsCanonicalizing(
            [$inside->id, $startingBefore->id, $endingAfter->id],
            $actual->pluck('id')->all(),
        );
    }

    public function testItDoesNotRetrieveEventsTouchingTheRangeBounds(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        Event::factory()->timeOff()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-22 22:00:00',
            'ends_at' => '2026-11-23 00:00:00',
        ]);
        Event::factory()->timeOff()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-30 00:00:00',
            'ends_at' => '2026-11-30 02:00:00',
        ]);

        // Act
        $actual = $this->eventRepository->getFromUserBetween(
            $user,
            CarbonImmutable::parse('2026-11-23 00:00:00'),
            CarbonImmutable::parse('2026-11-30 00:00:00'),
        );

        // Assert
        $this->assertCount(0, $actual);
    }

    public function testItComparesRangeInUtc(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->timeOff()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-22 12:00:00',
            'ends_at' => '2026-11-22 13:00:00',
        ]);

        // Act
        $actual = $this->eventRepository->getFromUserBetween(
            $user,
            CarbonImmutable::parse('2026-11-23 00:00:00', 'Pacific/Auckland'),
            CarbonImmutable::parse('2026-11-30 00:00:00', 'Pacific/Auckland'),
        );

        // Assert
        $this->assertTrue($actual->contains($event));
    }

    public function testItRetrievesOnlyTodayLessonsFromUser(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00'));
        $user = User::factory()->createOne(['timezone' => 'UTC']);
        $today = Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-25 10:00:00',
            'ends_at' => '2026-11-25 11:00:00',
        ]);
        Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-24 10:00:00',
            'ends_at' => '2026-11-24 11:00:00',
        ]);
        Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-26 10:00:00',
            'ends_at' => '2026-11-26 11:00:00',
        ]);

        // Act
        $actual = $this->eventRepository->getTodayLessonsFromUser($user);

        // Assert
        $this->assertSame([$today->id], $actual->pluck('id')->all());
    }

    public function testItUsesTheUserTimezoneToDefineToday(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00'));
        $user = User::factory()->createOne(['timezone' => 'Europe/Paris']);
        $earlyParisMorning = Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-24 23:30:00',
            'ends_at' => '2026-11-25 00:00:00',
        ]);
        Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-25 23:30:00',
            'ends_at' => '2026-11-26 00:00:00',
        ]);

        // Act
        $actual = $this->eventRepository->getTodayLessonsFromUser($user);

        // Assert
        $this->assertSame([$earlyParisMorning->id], $actual->pluck('id')->all());
    }

    public function testItDoesNotRetrieveTimeOffsAsTodayLessons(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00'));
        $user = User::factory()->createOne(['timezone' => 'UTC']);
        Event::factory()->timeOff()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-25 10:00:00',
            'ends_at' => '2026-11-25 11:00:00',
        ]);

        // Act
        $actual = $this->eventRepository->getTodayLessonsFromUser($user);

        // Assert
        $this->assertCount(0, $actual);
    }

    public function testItDoesNotRetrieveTodayLessonsFromAnotherUser(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00'));
        $user = User::factory()->createOne(['timezone' => 'UTC']);
        Event::factory()->createOne([
            'starts_at' => '2026-11-25 10:00:00',
            'ends_at' => '2026-11-25 11:00:00',
        ]);

        // Act
        $actual = $this->eventRepository->getTodayLessonsFromUser($user);

        // Assert
        $this->assertCount(0, $actual);
    }

    public function testItSortsTodayLessonsByStartTime(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00'));
        $user = User::factory()->createOne(['timezone' => 'UTC']);
        $afternoon = Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-25 15:00:00',
            'ends_at' => '2026-11-25 16:00:00',
        ]);
        $morning = Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-25 08:00:00',
            'ends_at' => '2026-11-25 09:00:00',
        ]);

        // Act
        $actual = $this->eventRepository->getTodayLessonsFromUser($user);

        // Assert
        $this->assertSame([$morning->id, $afternoon->id], $actual->pluck('id')->all());
    }

    public function testItStoresTimeOffEventWithoutALesson(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $createEventData = new CreateEventData(
            EventType::TimeOff,
            CarbonImmutable::parse('2000-01-01 00:00:00'),
            CarbonImmutable::parse('2000-01-02 00:00:00')
        );

        // Act
        $this->eventRepository->storeForUser($user, $createEventData);

        // Assert
        $storedEvent = $user->events()->sole();

        $this->assertSame(EventType::TimeOff, $storedEvent->type);
        $this->assertTrue($storedEvent->starts_at->equalTo('2000-01-01 00:00:00'));
        $this->assertTrue($storedEvent->ends_at->equalTo('2000-01-02 00:00:00'));
        $this->assertDatabaseCount('lessons', 0);
    }

    public function testItDoesNotStoreALessonEventIfStoringItsLessonFails(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $nonExistingStudentId = 999999999;
        $createEventData = new CreateEventData(
            EventType::Lesson,
            CarbonImmutable::parse('2000-01-01 00:00:00'),
            CarbonImmutable::parse('2000-01-02 00:00:00'),
            new CreateLessonData($nonExistingStudentId, LessonStatus::Planned, 'Orphan lesson'),
        );

        // Act & Assert
        $this->assertThrows(
            fn() => $this->eventRepository->storeForUser($user, $createEventData),
            QueryException::class
        );

        // Assert
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('lessons', 0);
    }

    public function testItStoresALessonEventWithItsLesson(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $student = Student::factory()->createOne();
        $createEventData = new CreateEventData(
            EventType::Lesson,
            CarbonImmutable::parse('2000-01-01 00:00:00'),
            CarbonImmutable::parse('2000-01-02 00:00:00'),
            new CreateLessonData($student->id, LessonStatus::Planned, $student->full_name),
        );

        // Act
        $actual = $this->eventRepository->storeForUser($user, $createEventData);

        // Assert
        $storedEvent = $user->events()->sole();

        $this->assertTrue($actual->is($storedEvent));
        $this->assertSame(EventType::Lesson, $storedEvent->type);
        $this->assertTrue($storedEvent->starts_at->equalTo('2000-01-01 00:00:00'));
        $this->assertTrue($storedEvent->ends_at->equalTo('2000-01-02 00:00:00'));
        $this->assertDatabaseHas('lessons', [
            'event_id' => $storedEvent->id,
            'student_id' => $student->id,
            'status' => LessonStatus::Planned,
            'title' => $student->full_name,
        ]);
    }

    public function testItUpdatesTimeOffEventWithoutTouchingLessons(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->timeOff()->createOne(['user_id' => $user->id]);
        $updateEventData = UpdateEventData::forTimeOff(
            CarbonImmutable::parse('2000-01-01 00:00:00'),
            CarbonImmutable::parse('2000-01-02 00:00:00')
        );

        // Act
        $this->eventRepository->update($event, $updateEventData);

        // Assert
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'type' => EventType::TimeOff,
            'starts_at' => '2000-01-01 00:00:00',
            'ends_at' => '2000-01-02 00:00:00',
        ]);
        $this->assertDatabaseCount('lessons', 0);
    }

    public function testItUpdatesALessonEventWithItsLesson(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->hasLesson(['title' => 'Event Title'])
            ->createOne([
                'user_id' => $user->id,
                'type' => EventType::Lesson,
                'starts_at' => '2000-01-01 00:00:00',
                'ends_at' => '2000-01-02 00:00:00',
            ]);
        $updateEventData = UpdateEventData::forLesson('Modified Event Title');

        // Act
        $this->eventRepository->update($event, $updateEventData);

        // Assert
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'type' => EventType::Lesson,
            'starts_at' => '2000-01-01 00:00:00',
            'ends_at' => '2000-01-02 00:00:00',
        ]);
        $this->assertDatabaseMissing('lessons', [
            'event_id' => $event->id,
            'title' => 'Event Title',
        ]);
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'title' => 'Modified Event Title',
        ]);
    }

    public function testItPlansAnEvent(): void
    {
        // Arrange
        $event = Event::factory()->hasLesson(['status' => LessonStatus::Requested])->createOne();

        // Act
        $this->eventRepository->plan($event);

        // Assert
        $this->assertDatabaseMissing('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Requested,
        ]);
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Planned,
        ]);
    }

    public function testItLinksALessonToItsCalendarEvent(): void
    {
        // Arrange
        $event = Event::factory()->hasLesson(['meeting_url' => null])->createOne();

        // Act
        $this->eventRepository->linkToCalendarEvent(
            $event,
            new CreatedCalendarEventData('google-event-id', 'https://meet.google.com/abc-defg-hij'),
        );

        // Assert
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'google_event_id' => 'google-event-id',
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
        ]);
    }

    public function testItUnlinksALessonFromItsCalendarEvent(): void
    {
        // Arrange
        $event = Event::factory()->hasLesson(['google_event_id' => 'google-event-id'])->createOne();

        // Act
        $this->eventRepository->unlinkFromCalendarEvent($event);

        // Assert
        $this->assertDatabaseHas('lessons', ['event_id' => $event->id, 'google_event_id' => null]);
    }

    public function testItUpdatesTheMeetingUrlOfALesson(): void
    {
        // Arrange
        $event = Event::factory()->hasLesson(['meeting_url' => null])->createOne();

        // Act
        $this->eventRepository->updateMeetingUrl($event, 'https://meet.google.com/abc-defg-hij');

        // Assert
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
        ]);
    }

    public function testItCancelsAnEvent(): void
    {
        // Arrange
        $event = Event::factory()->hasLesson(['status' => LessonStatus::Planned])->createOne();

        // Act
        $this->eventRepository->cancel($event);

        // Assert
        $this->assertDatabaseMissing('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Planned,
        ]);
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Cancelled,
        ]);
    }

    public function testItDeletesAnEvent(): void
    {
        // Arrange
        $event = Event::factory()->createOne();

        // Act
        $this->eventRepository->delete($event);

        // Assert
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }
}

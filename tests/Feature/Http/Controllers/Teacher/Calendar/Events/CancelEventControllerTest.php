<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Teacher\Calendar\Events;

use App\Enums\LessonStatus;
use App\Models\Event;
use App\Models\GoogleAccount;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Carbon\CarbonImmutable;
use Tests\Feature\FeatureTestCase;

final class CancelEventControllerTest extends FeatureTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        // Act
        $actual = $this->patch('/teacher/calendar/events/1/cancel');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItForbidsCancellingOfTimeOff(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->timeOff()->createOne(['user_id' => $user->id]);

        // Act
        $actual = $this->actingAs($user)->patch("/teacher/calendar/events/{$event->id}/cancel");

        // Assert
        $actual->assertForbidden();
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'user_id' => $user->id,
        ]);
    }

    public function testItForbidsCancellingLessonOfAnotherUser(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $otherUser = User::factory()->createOne();
        $event = Event::factory()->hasLesson(['status' => LessonStatus::Planned])->createOne(['user_id' => $otherUser->id]);

        // Act
        $actual = $this->actingAs($user)->patch("/teacher/calendar/events/{$event->id}/cancel");

        // Assert
        $actual->assertForbidden();
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'user_id' => $otherUser->id,
        ]);
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Planned,
        ]);
        $this->assertDatabaseMissing('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Cancelled,
        ]);
    }

    public function testItForbidsCancellingCancelledLesson(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->hasLesson(['status' => LessonStatus::Cancelled])->createOne(['user_id' => $user->id]);

        // Act
        $actual = $this->actingAs($user)->patch("/teacher/calendar/events/{$event->id}/cancel");

        // Assert
        $actual->assertForbidden();
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Cancelled,
        ]);
    }

    public function testItForbidsCancellingPastLesson(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->hasLesson(['status' => LessonStatus::Planned])->createOne([
            'user_id' => $user->id,
            'starts_at' => CarbonImmutable::parse('2000-01-01 00:00:00'),
        ]);

        // Act
        $actual = $this->actingAs($user)->patch("/teacher/calendar/events/{$event->id}/cancel");

        // Assert
        $actual->assertForbidden();
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Planned,
        ]);
        $this->assertDatabaseMissing('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Cancelled,
        ]);
    }

    public function testItCancelsLesson(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->hasLesson(['status' => LessonStatus::Planned])->createOne([
            'user_id' => $user->id,
            'starts_at' => CarbonImmutable::parse('3000-01-01 00:00:00'),
        ]);

        // Act
        $actual = $this->actingAs($user)->patch("/teacher/calendar/events/{$event->id}/cancel");

        // Assert
        $actual->assertRedirect('/teacher/calendar');
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseMissing('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Planned,
        ]);
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'status' => LessonStatus::Cancelled,
        ]);
    }

    public function testItDeletesTheLessonFromTheGoogleCalendar(): void
    {
        // Arrange
        $calendarGateway = $this->spy(CalendarGateway::class);
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = Event::factory()
            ->hasLesson(['status' => LessonStatus::Planned, 'google_event_id' => 'google-event-id'])
            ->createOne([
                'user_id' => $googleAccount->user_id,
                'starts_at' => CarbonImmutable::parse('3000-01-01 00:00:00'),
            ]);

        // Act
        $this->actingAs(User::query()->findOrFail($googleAccount->user_id))
            ->patch("/teacher/calendar/events/{$event->id}/cancel");

        // Assert
        $calendarGateway->shouldHaveReceived('deleteEvent')
            ->once()
            ->with($googleAccount->refresh_token, 'lessons-calendar', 'google-event-id');
    }

    public function testItRedirectsBackToTheDisplayedWeek(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->hasLesson(['status' => LessonStatus::Planned])->createOne([
            'user_id' => $user->id,
            'starts_at' => CarbonImmutable::parse('3000-01-01 00:00:00'),
        ]);

        // Act
        $actual = $this->actingAs($user)
            ->from('/teacher/calendar?week=2026-11-16')
            ->patch("/teacher/calendar/events/{$event->id}/cancel");

        // Assert
        $actual->assertRedirect('/teacher/calendar?week=2026-11-16');
    }
}

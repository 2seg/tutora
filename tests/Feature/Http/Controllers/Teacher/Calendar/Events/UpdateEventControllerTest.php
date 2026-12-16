<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Teacher\Calendar\Events;

use App\Data\Calendar\CalendarEventData;
use App\Models\Event;
use App\Models\GoogleAccount;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Carbon\CarbonImmutable;
use Mockery;
use Tests\Feature\FeatureTestCase;

final class UpdateEventControllerTest extends FeatureTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        // Act
        $actual = $this->patch('/teacher/calendar/events/1');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItForbidsUpdatingEventOfAnotherUser(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $otherUser = User::factory()->createOne();
        $event = Event::factory()->hasLesson(['title' => 'Event Title'])->createOne(['user_id' => $otherUser->id]);
        $data = ['title' => 'Modified Event Title'];

        // Act
        $actual = $this->actingAs($user)->patch('/teacher/calendar/events/' . $event->id, $data);

        // Assert
        $actual->assertForbidden();
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'user_id' => $otherUser->id,
        ]);
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'title' => 'Event Title',
        ]);
        $this->assertDatabaseMissing('lessons', [
            'event_id' => $event->id,
            'title' => 'Modified Event Title',
        ]);
    }

    public function testItForbidsUpdatingPastLesson(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->hasLesson(['title' => 'Event Title'])->createOne([
            'user_id' => $user->id,
            'starts_at' => '2000-01-01 00:00:00',
        ]);
        $data = ['title' => 'Modified Event Title'];

        // Act
        $actual = $this->actingAs($user)->patch('/teacher/calendar/events/' . $event->id, $data);

        // Assert
        $actual->assertForbidden();
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'title' => 'Event Title',
        ]);
        $this->assertDatabaseMissing('lessons', [
            'event_id' => $event->id,
            'title' => 'Modified Event Title',
        ]);
    }

    public function testItUpdatesLesson(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->hasLesson(['title' => 'Event Title'])->createOne([
            'user_id' => $user->id,
            'starts_at' => CarbonImmutable::now()->addWeek(),
        ]);
        $data = ['title' => 'Modified Event Title'];

        // Act
        $actual = $this->actingAs($user)->patch('/teacher/calendar/events/' . $event->id, $data);

        // Assert
        $actual->assertRedirect('/teacher/calendar');
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'user_id' => $user->id,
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

    public function testItUpdatesTheLessonInTheGoogleCalendar(): void
    {
        // Arrange
        $calendarGateway = $this->spy(CalendarGateway::class);
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = Event::factory()->hasLesson(['google_event_id' => 'google-event-id'])->createOne([
            'user_id' => $googleAccount->user_id,
            'starts_at' => CarbonImmutable::now()->addWeek(),
        ]);

        // Act
        $this->actingAs(User::query()->findOrFail($googleAccount->user_id))
            ->patch('/teacher/calendar/events/' . $event->id, ['title' => 'Modified Event Title']);

        // Assert
        $calendarGateway->shouldHaveReceived('updateEvent')
            ->once()
            ->with(
                $googleAccount->refresh_token,
                'lessons-calendar',
                'google-event-id',
                Mockery::on(fn(CalendarEventData $actual) => $actual->title === 'Modified Event Title'),
            );
    }

    public function testItUpdatesTimeOff(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->timeOff()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2000-01-01 00:00:00',
            'ends_at' => '2000-01-02 00:00:00',
        ]);
        $data = [
            'starts_at' => '2000-01-02 00:00:00',
            'ends_at' => '2000-01-03 00:00:00',
        ];

        // Act
        $actual = $this->actingAs($user)->patch('/teacher/calendar/events/' . $event->id, $data);

        // Assert
        $actual->assertRedirect('/teacher/calendar');
        $this->assertDatabaseMissing('events', [
            'id' => $event->id,
            'user_id' => $user->id,
            'starts_at' => '2000-01-01 00:00:00',
            'ends_at' => '2000-01-02 00:00:00',
        ]);
        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'user_id' => $user->id,
            'starts_at' => '2000-01-02 00:00:00',
            'ends_at' => '2000-01-03 00:00:00',
        ]);
    }

    public function testItRedirectsBackToTheDisplayedWeek(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->hasLesson(['title' => 'Event Title'])->createOne([
            'user_id' => $user->id,
            'starts_at' => CarbonImmutable::now()->addWeek(),
        ]);

        // Act
        $actual = $this->actingAs($user)
            ->from('/teacher/calendar?week=2026-11-16')
            ->patch('/teacher/calendar/events/' . $event->id, ['title' => 'Modified Event Title']);

        // Assert
        $actual->assertRedirect('/teacher/calendar?week=2026-11-16');
    }
}

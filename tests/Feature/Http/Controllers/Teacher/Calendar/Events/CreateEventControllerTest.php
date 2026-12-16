<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Teacher\Calendar\Events;

use App\Data\Calendar\CreatedCalendarEventData;
use App\Models\GoogleAccount;
use App\Models\Student;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Mockery\MockInterface;
use Tests\Feature\FeatureTestCase;

final class CreateEventControllerTest extends FeatureTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        // Act
        $actual = $this->post('/teacher/calendar/events');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItStoresATimeOffEvent(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $data = [
            'type' => 'time_off',
            'starts_at' => '2000-01-01 00:00:00',
            'ends_at' => '2010-01-01 00:00:00',
        ];

        // Act
        $actual = $this->actingAs($user)->post('/teacher/calendar/events', $data);

        // Assert
        $user->refresh();
        $actual->assertRedirect('/teacher/calendar');
        $this->assertCount(1, $user->events);
        $this->assertNull($user->events->firstOrFail()->lesson);
    }

    public function testItStoresALessonEvent(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $student = Student::factory()->createOne(['user_id' => $user->id]);
        $data = [
            'type' => 'lesson',
            'starts_at' => '2000-01-01 00:00:00',
            'ends_at' => '2010-01-01 00:00:00',
            'status' => 'planned',
            'student_id' => $student->id,
            'title' => $student->full_name,
        ];

        // Act
        $actual = $this->actingAs($user)->post('/teacher/calendar/events', $data);

        // Assert
        $user->refresh();
        $actual->assertRedirect('/teacher/calendar');
        $this->assertCount(1, $user->events);
        $this->assertNotNull($user->events->firstOrFail()->lesson);
    }

    public function testItAddsANewLessonToTheGoogleCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $student = Student::factory()->createOne(['user_id' => $googleAccount->user_id]);
        $this->mock(CalendarGateway::class, fn(MockInterface $gateway) => $gateway
            ->shouldReceive('createEvent')
            ->andReturn(new CreatedCalendarEventData('google-event-id', 'https://meet.google.com/abc-defg-hij')));
        $data = [
            'type' => 'lesson',
            'starts_at' => '2000-01-01 00:00:00',
            'ends_at' => '2000-01-01 01:00:00',
            'status' => 'planned',
            'student_id' => $student->id,
            'title' => $student->full_name,
        ];

        // Act
        $this->actingAs(User::query()->findOrFail($googleAccount->user_id))->post('/teacher/calendar/events', $data);

        // Assert
        $this->assertDatabaseHas('lessons', [
            'student_id' => $student->id,
            'google_event_id' => 'google-event-id',
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
        ]);
    }

    public function testItForbidsALessonForAnotherUsersStudent(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $otherUser = User::factory()->createOne();
        $student = Student::factory()->createOne(['user_id' => $otherUser->id]);
        $data = [
            'type' => 'lesson',
            'starts_at' => '2000-01-01 00:00:00',
            'ends_at' => '2010-01-01 00:00:00',
            'status' => 'planned',
            'student_id' => $student->id,
            'title' => $student->full_name,
        ];

        // Act
        $actual = $this->actingAs($user)->post('/teacher/calendar/events', $data);

        // Assert
        $actual->assertForbidden();
        $this->assertDatabaseCount('events', 0);
    }

    public function testItRedirectsBackToTheDisplayedWeek(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $data = [
            'type' => 'time_off',
            'starts_at' => '2000-01-01 00:00:00',
            'ends_at' => '2010-01-01 00:00:00',
        ];

        // Act
        $actual = $this->actingAs($user)
            ->from('/teacher/calendar?week=2026-11-16')
            ->post('/teacher/calendar/events', $data);

        // Assert
        $actual->assertRedirect('/teacher/calendar?week=2026-11-16');
    }
}

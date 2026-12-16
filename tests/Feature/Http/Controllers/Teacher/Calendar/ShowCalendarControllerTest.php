<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Teacher\Calendar;

use App\Models\Availability;
use App\Models\Event;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Tests\Feature\FeatureTestCase;

final class ShowCalendarControllerTest extends FeatureTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        /// Act
        $actual = $this->getInertiaPage('/teacher/calendar');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItCallsTheExpectedComponent(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $expected = 'teacher/Calendar';

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', $expected);
    }

    public function testItSendsEventsOfTheCurrentWeekToInertia(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00'));
        $user = User::factory()->createOne(['timezone' => 'UTC']);
        $event = Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-24 10:00:00',
            'ends_at' => '2026-11-24 11:00:00',
        ]);
        Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-12-01 10:00:00',
            'ends_at' => '2026-12-01 11:00:00',
        ]);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar');

        // Assert
        $actual->assertJsonCount(1, 'props.events');
        $actual->assertJsonPath('props.events.0.id', $event->id);
    }

    public function testItSendsEventsOverflowingOnTheWeek(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00'));
        $user = User::factory()->createOne(['timezone' => 'UTC']);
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
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar');

        // Assert
        $this->assertEqualsCanonicalizing(
            [$startingBefore->id, $endingAfter->id],
            array_column($actual->json('props.events'), 'id'),
        );
    }

    public function testItSendsCurrentWeekStartInUserTimezone(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-11-22 20:00:00'));
        $user = User::factory()->createOne(['timezone' => 'Pacific/Auckland']);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar');

        // Assert
        $actual->assertJsonPath('props.weekStart', '2026-11-23');
    }

    public function testItSendsEventsOfTheRequestedWeek(): void
    {
        // Arrange
        $this->travelTo(CarbonImmutable::parse('2026-11-25 12:00:00'));
        $user = User::factory()->createOne(['timezone' => 'UTC']);
        $event = Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-17 10:00:00',
            'ends_at' => '2026-11-17 11:00:00',
        ]);
        Event::factory()->createOne([
            'user_id' => $user->id,
            'starts_at' => '2026-11-24 10:00:00',
            'ends_at' => '2026-11-24 11:00:00',
        ]);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar?week=2026-11-16');

        // Assert
        $actual->assertJsonPath('props.weekStart', '2026-11-16');
        $actual->assertJsonCount(1, 'props.events');
        $actual->assertJsonPath('props.events.0.id', $event->id);
    }

    public function testItNormalisesRequestedWeekToItsMonday(): void
    {
        // Arrange
        $user = User::factory()->createOne(['timezone' => 'UTC']);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar?week=2026-11-19');

        // Assert
        $actual->assertJsonPath('props.weekStart', '2026-11-16');
    }

    public function testItRejectsInvalidWeek(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar?week=foo');

        // Assert
        $actual->assertSessionHasErrors('week');
    }

    public function testItSendsAvailabilitiesToInertia(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $availabilities = Availability::factory()
            ->state(['user_id' => $user->id])
            ->createMany(2);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar');

        // Assert
        $actual->assertJsonCount(2, 'props.availabilities');
        $actual->assertJsonPath('props.availabilities.0.id', $availabilities->firstOrFail()->id);
    }

    public function testItSendsSelectedEventIdFromQuery(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $event = Event::factory()->createOne(['user_id' => $user->id]);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage("/teacher/calendar?event=$event->id");

        // Assert
        $actual->assertJsonPath('props.selectedEventId', $event->id);
    }

    public function testSelectedEventIdIsNullWithoutQuery(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar');

        // Assert
        $actual->assertJsonPath('props.selectedEventId', null);
    }

    public function testItDoesNotSendStudentsOnInitialLoad(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        Student::factory()->createOne(['user_id' => $user->id]);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar');

        // Assert
        $actual->assertJsonMissingPath('props.students');
    }

    public function testItSendsStudentsAsDeferredProp(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $students = Student::factory()
            ->state(['user_id' => $user->id])
            ->createMany(2);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/calendar', [
            'X-Inertia-Partial-Component' => 'teacher/Calendar',
            'X-Inertia-Partial-Data' => 'students',
        ]);

        // Assert
        $actual->assertJsonCount(2, 'props.students');
        $actual->assertJsonPath('props.students.0.id', $students->firstOrFail()->id);
    }
}

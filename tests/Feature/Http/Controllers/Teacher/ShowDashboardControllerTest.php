<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Teacher;

use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Tests\Feature\FeatureTestCase;

final class ShowDashboardControllerTest extends FeatureTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        // Act
        $actual = $this->getInertiaPage('/teacher');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItCallsTheExpectedComponent(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $expected = 'teacher/Dashboard';

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', $expected);
    }

    public function testItSendsTodayLessonsToInertia(): void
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
            'starts_at' => '2026-11-26 10:00:00',
            'ends_at' => '2026-11-26 11:00:00',
        ]);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher');

        // Assert
        $actual->assertJsonCount(1, 'props.todayLessons');
        $actual->assertJsonPath('props.todayLessons.0.id', $today->id);
    }
}

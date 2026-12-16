<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Google;

use App\Data\Calendar\CalendarData;
use App\Models\GoogleAccount;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Illuminate\Support\Collection;
use Mockery\MockInterface;
use Tests\Feature\FeatureTestCase;

final class ChooseGoogleCalendarControllerTest extends FeatureTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        // Act
        $actual = $this->patch('/auth/google/calendar');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItSavesTheCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne();
        $this->fakeOwnedCalendars();

        // Act
        $actual = $this->actingAs(User::query()->findOrFail($googleAccount->user_id))
            ->patch('/auth/google/calendar', ['calendar_id' => 'lessons-calendar']);

        // Assert
        $actual->assertRedirect('/settings');
        $this->assertSame('lessons-calendar', $googleAccount->refresh()->calendar_id);
    }

    public function testItRejectsACalendarTheUserDoesNotOwn(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne();
        $this->fakeOwnedCalendars();

        // Act
        $actual = $this->actingAs(User::query()->findOrFail($googleAccount->user_id))
            ->from('/settings')
            ->patch('/auth/google/calendar', ['calendar_id' => 'someone-else-calendar']);

        // Assert
        $actual->assertRedirect('/settings');
        $actual->assertSessionHasErrors('google');
        $this->assertNull($googleAccount->refresh()->calendar_id);
    }

    public function testItReturnsNotFoundWhenGoogleIsNotConnected(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $actual = $this->actingAs($user)->patch('/auth/google/calendar', ['calendar_id' => 'lessons-calendar']);

        // Assert
        $actual->assertNotFound();
    }

    private function fakeOwnedCalendars(): void
    {
        $this->mock(CalendarGateway::class, fn(MockInterface $gateway) => $gateway
            ->shouldReceive('getOwnedCalendars')
            ->andReturn(new Collection([new CalendarData('lessons-calendar', 'Lessons')])));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Teacher;

use App\Data\Calendar\CalendarData;
use App\Exceptions\CalendarConnectionFailed;
use App\Models\GoogleAccount;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Illuminate\Support\Collection;
use Mockery\MockInterface;
use Tests\Feature\FeatureTestCase;

final class ShowSettingsControllerTest extends FeatureTestCase
{
    private const array CALENDARS_ONLY = [
        'X-Inertia-Partial-Component' => 'teacher/Settings',
        'X-Inertia-Partial-Data' => 'calendars',
    ];

    public function testGuestIsRedirectedToLogin(): void
    {
        // Act
        $actual = $this->getInertiaPage('/settings');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItShowsThatGoogleIsNotConnected(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/settings');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', 'teacher/Settings');
        $actual->assertJsonPath('props.isGoogleConnected', false);
        $actual->assertJsonMissingPath('deferredProps');
    }

    public function testItShowsTheSelectedCalendarWithoutWaitingForGoogle(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $this->mock(CalendarGateway::class)->shouldNotReceive('getOwnedCalendars');

        // Act
        $actual = $this->actingAs(User::query()->findOrFail($googleAccount->user_id))->getInertiaPage('/settings');

        // Assert
        $actual->assertJsonPath('props.isGoogleConnected', true);
        $actual->assertJsonPath('props.selectedCalendarId', 'lessons-calendar');
        $actual->assertJsonMissingPath('props.calendars');
        $actual->assertJsonPath('deferredProps.default', ['calendars']);
    }

    public function testItNeverSendsTheRefreshToken(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['refresh_token' => 'secret-refresh-token']);

        // Act
        $actual = $this->actingAs(User::query()->findOrFail($googleAccount->user_id))->getInertiaPage('/settings');

        // Assert
        $actual->assertDontSee('secret-refresh-token');
    }

    public function testItSendsTheCalendarsWhenAskedFor(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne();
        $this->mock(CalendarGateway::class, fn(MockInterface $gateway) => $gateway
            ->shouldReceive('getOwnedCalendars')
            ->once()
            ->with($googleAccount->refresh_token)
            ->andReturn(new Collection([new CalendarData('lessons-calendar', 'Lessons')])));

        // Act
        $actual = $this->actingAs(User::query()->findOrFail($googleAccount->user_id))
            ->getInertiaPage('/settings', self::CALENDARS_ONLY);

        // Assert
        $actual->assertJsonPath('props.calendars', [['id' => 'lessons-calendar', 'name' => 'Lessons']]);
    }

    public function testItStillRespondsWhenTheConnectionIsLost(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne();
        $this->mock(CalendarGateway::class, fn(MockInterface $gateway) => $gateway
            ->shouldReceive('getOwnedCalendars')
            ->andThrow(new CalendarConnectionFailed()));

        // Act
        $actual = $this->actingAs(User::query()->findOrFail($googleAccount->user_id))
            ->getInertiaPage('/settings', self::CALENDARS_ONLY);

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('rescuedProps', ['calendars']);
    }
}

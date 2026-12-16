<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Google;

use App\Exceptions\CalendarConnectionFailed;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Mockery\MockInterface;
use Tests\Feature\FeatureTestCase;

final class GoogleCallbackControllerTest extends FeatureTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        // Act
        $actual = $this->get('/auth/google/callback');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItConnectsTheGoogleAccount(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $this->mock(CalendarGateway::class, fn(MockInterface $gateway) => $gateway
            ->shouldReceive('exchangeCodeForRefreshToken')
            ->once()
            ->with('authorization-code')
            ->andReturn('refresh-token'));

        // Act
        $actual = $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'state'])
            ->get('/auth/google/callback?code=authorization-code&state=state');

        // Assert
        $actual->assertRedirect('/settings');
        $actual->assertSessionHasNoErrors();
        $this->assertSame('refresh-token', $user->googleAccount()->sole()->refresh_token);
    }

    public function testItRejectsAStateThatDoesNotMatchTheSession(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $this->mock(CalendarGateway::class)->shouldNotReceive('exchangeCodeForRefreshToken');

        // Act
        $actual = $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'state'])
            ->get('/auth/google/callback?code=authorization-code&state=forged');

        // Assert
        $actual->assertRedirect('/settings');
        $actual->assertSessionHasErrors('google');
        $this->assertDatabaseEmpty('google_accounts');
    }

    public function testItExplainsThatTheAccessWasDenied(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $actual = $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'state'])
            ->get('/auth/google/callback?error=access_denied&state=state');

        // Assert
        $actual->assertRedirect('/settings');
        $actual->assertSessionHasErrors([
            'google' => 'You didn\'t give Tutora access to your Google Calendar.',
        ]);
    }

    public function testItReturnsToTheSettingsWhenGoogleRefusesTheCode(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $this->mock(CalendarGateway::class, fn(MockInterface $gateway) => $gateway
            ->shouldReceive('exchangeCodeForRefreshToken')
            ->andThrow(new CalendarConnectionFailed()));

        // Act
        $actual = $this->actingAs($user)
            ->withSession(['google_oauth_state' => 'state'])
            ->get('/auth/google/callback?code=used-code&state=state');

        // Assert
        $actual->assertRedirect('/settings');
        $actual->assertSessionHasErrors('google');
        $this->assertDatabaseEmpty('google_accounts');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Google;

use App\Models\GoogleAccount;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Mockery\MockInterface;
use Tests\Feature\FeatureTestCase;

final class DisconnectGoogleControllerTest extends FeatureTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        // Act
        $actual = $this->delete('/auth/google');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItRevokesTheAccessAndDeletesOnlyTheAccountOfTheUser(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne();
        $otherGoogleAccount = GoogleAccount::factory()->createOne();
        $this->mock(CalendarGateway::class, fn(MockInterface $gateway) => $gateway
            ->shouldReceive('revokeAccess')
            ->once());

        // Act
        $actual = $this->actingAs(User::query()->findOrFail($googleAccount->user_id))->delete('/auth/google');

        // Assert
        $actual->assertRedirect('/settings');
        $this->assertModelMissing($googleAccount);
        $this->assertModelExists($otherGoogleAccount);
    }

    public function testItReturnsNotFoundWhenGoogleIsNotConnected(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $actual = $this->actingAs($user)->delete('/auth/google');

        // Assert
        $actual->assertNotFound();
    }
}

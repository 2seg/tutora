<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Teacher;

use App\Models\GoogleAccount;
use App\Models\User;
use Tests\Feature\FeatureTestCase;

final class ShowSettingsControllerTest extends FeatureTestCase
{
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
        $user = User::factory()->create();

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/settings');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', 'teacher/Settings');
        $actual->assertJsonPath('props.isGoogleConnected', false);
    }

    public function testItShowsThatGoogleIsConnected(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create();

        // Act
        $actual = $this->actingAs(User::query()->findOrFail($googleAccount->user_id))->getInertiaPage('/settings');

        // Assert
        $actual->assertJsonPath('props.isGoogleConnected', true);
    }

    public function testItNeverSendsTheRefreshToken(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create(['refresh_token' => 'secret-refresh-token']);

        // Act
        $actual = $this->actingAs(User::query()->findOrFail($googleAccount->user_id))->getInertiaPage('/settings');

        // Assert
        $actual->assertDontSee('secret-refresh-token');
    }
}

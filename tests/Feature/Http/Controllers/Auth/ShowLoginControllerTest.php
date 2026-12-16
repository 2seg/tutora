<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Auth;

use App\Models\User;
use Tests\Feature\FeatureTestCase;

final class ShowLoginControllerTest extends FeatureTestCase
{
    public function testItCallsTheExpectedComponent(): void
    {
        // Arrange
        $expected = 'auth/Login';

        // Act
        $actual = $this->getInertiaPage('/login');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', $expected);
    }

    public function testSignedInUserIsRedirectedToDashboard(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/login');

        // Assert
        $actual->assertRedirect('/teacher');
    }
}

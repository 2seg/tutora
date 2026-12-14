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
        $actual = $this->get('/login');

        // Assert
        $actual->assertOk();
        $this->assertSame($expected, $actual->inertiaPage()['component']);
    }

    public function testSignedInUserIsRedirectedToDashboard(): void
    {
        // Arrange
        $user = User::factory()->create();

        // Act
        $actual = $this->actingAs($user)->get('/login');

        // Assert
        $actual->assertRedirect('/teacher');
    }
}

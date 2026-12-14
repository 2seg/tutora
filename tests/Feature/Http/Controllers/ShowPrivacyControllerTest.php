<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Tests\Feature\FeatureTestCase;

final class ShowPrivacyControllerTest extends FeatureTestCase
{
    public function testItCallsTheExpectedComponentForAGuest(): void
    {
        // Arrange
        $expected = 'public/Privacy';

        // Act
        $actual = $this->get('/privacy');

        // Assert
        $actual->assertOk();
        $this->assertSame($expected, $actual->inertiaPage()['component']);
    }

    public function testItCallsTheExpectedComponentForASignedInUser(): void
    {
        // Arrange
        $user = User::factory()->create();
        $expected = 'public/Privacy';

        // Act
        $actual = $this->actingAs($user)->get('/privacy');

        // Assert
        $actual->assertOk();
        $this->assertSame($expected, $actual->inertiaPage()['component']);
    }
}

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
        $actual = $this->getInertiaPage('/privacy');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', $expected);
    }

    public function testItCallsTheExpectedComponentForASignedInUser(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $expected = 'public/Privacy';

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/privacy');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', $expected);
    }
}

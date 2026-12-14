<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Tests\Feature\FeatureTestCase;

final class ShowHomeControllerTest extends FeatureTestCase
{
    public function testItCallsTheExpectedComponentForAGuest(): void
    {
        // Arrange
        $expected = 'public/Home';

        // Act
        $actual = $this->get('/');

        // Assert
        $actual->assertOk();
        $this->assertSame($expected, $actual->inertiaPage()['component']);
    }

    public function testItCallsTheExpectedComponentForASignedInUser(): void
    {
        // Arrange
        $user = User::factory()->create();
        $expected = 'public/Home';

        // Act
        $actual = $this->actingAs($user)->get('/');

        // Assert
        $actual->assertOk();
        $this->assertSame($expected, $actual->inertiaPage()['component']);
    }
}

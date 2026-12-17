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
        $actual = $this->getInertiaPage('/');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', $expected);
    }

    public function testItCallsTheExpectedComponentForASignedInUser(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $expected = 'public/Home';

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', $expected);
    }

    public function testItPassesTheMainTeacherSlug(): void
    {
        // Arrange
        User::factory()->createOne(['first_name' => 'Jane', 'last_name' => 'Doe']);
        User::factory()->createOne(['first_name' => 'John', 'last_name' => 'Smith']);

        // Act
        $actual = $this->getInertiaPage('/');

        // Assert
        $actual->assertJsonPath('props.teacherSlug', 'jane-doe');
    }

    public function testItPassesNoTeacherSlugWithoutTeacher(): void
    {
        // Act
        $actual = $this->getInertiaPage('/');

        // Assert
        $actual->assertJsonPath('props.teacherSlug', null);
    }
}

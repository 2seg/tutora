<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Tests\Feature\FeatureTestCase;

final class ShowTeacherControllerTest extends FeatureTestCase
{
    public function testItCallsTheExpectedComponent(): void
    {
        // Arrange
        User::factory()->createOne(['first_name' => 'Jane', 'last_name' => 'Doe']);
        $expected = 'public/Teacher';

        // Act
        $actual = $this->getInertiaPage('/your-teacher/jane-doe');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', $expected);
    }

    public function testItPassesTheTeacherProfile(): void
    {
        // Arrange
        User::factory()->createOne([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'bio' => 'I love teaching.',
            'avatar_img' => '/media/jane-doe.webp',
            'intro_video' => '/media/jane-doe-intro.mp4',
        ]);
        $expected = [
            'firstName' => 'Jane',
            'lastName' => 'Doe',
            'bio' => 'I love teaching.',
            'photoUrl' => '/media/jane-doe.webp',
            'videoUrl' => '/media/jane-doe-intro.mp4',
        ];

        // Act
        $actual = $this->getInertiaPage('/your-teacher/jane-doe');

        // Assert
        $actual->assertJsonPath('props.teacher', $expected);
    }

    public function testItReturnsNotFoundForAnUnknownTeacher(): void
    {
        // Act
        $actual = $this->getInertiaPage('/your-teacher/unknown-teacher');

        // Assert
        $actual->assertNotFound();
    }
}

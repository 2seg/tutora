<?php

declare(strict_types=1);

namespace Tests\Feature\Repositories\User;

use App\Models\User;
use App\Repositories\User\EloquentUserRepository;
use Tests\Feature\FeatureTestCase;

final class EloquentUserRepositoryTest extends FeatureTestCase
{
    private readonly EloquentUserRepository $userRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRepository = new EloquentUserRepository();
    }

    public function testItFindsTheFirstCreatedUserAsTheMainTeacher(): void
    {
        // Arrange
        $mainTeacher = User::factory()->createOne();
        User::factory()->createOne();

        // Act
        $actual = $this->userRepository->findMainTeacher();

        // Assert
        $this->assertTrue($mainTeacher->is($actual));
    }

    public function testItFindsNoMainTeacherWithoutUser(): void
    {
        // Act
        $actual = $this->userRepository->findMainTeacher();

        // Assert
        $this->assertNull($actual);
    }
}

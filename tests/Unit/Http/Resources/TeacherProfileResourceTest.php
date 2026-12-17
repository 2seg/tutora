<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Resources;

use App\Http\Resources\TeacherProfileResource;
use App\Models\User;
use Illuminate\Http\Request;
use Tests\Unit\UnitTestCase;

final class TeacherProfileResourceTest extends UnitTestCase
{
    private readonly Request $request;
    private readonly User $user;

    protected function setUp(): void
    {
        $this->request = new Request();
        $this->user = new User();
    }

    public function testItSerializesTeacherFirstName(): void
    {
        // Arrange
        $this->user->first_name = 'Jane';

        // Act
        $actual = (new TeacherProfileResource($this->user))->resolve($this->request);

        // Assert
        $this->assertSame('Jane', $actual['firstName']);
    }

    public function testItSerializesTeacherLastName(): void
    {
        // Arrange
        $this->user->last_name = 'Doe';

        // Act
        $actual = (new TeacherProfileResource($this->user))->resolve($this->request);

        // Assert
        $this->assertSame('Doe', $actual['lastName']);
    }

    public function testItSerializesTeacherBio(): void
    {
        // Arrange
        $this->user->bio = 'I love teaching.';

        // Act
        $actual = (new TeacherProfileResource($this->user))->resolve($this->request);

        // Assert
        $this->assertSame('I love teaching.', $actual['bio']);
    }

    public function testItSerializesTeacherAvatarImgAsPhotoUrl(): void
    {
        // Arrange
        $this->user->avatar_img = '/media/jane-doe.webp';

        // Act
        $actual = (new TeacherProfileResource($this->user))->resolve($this->request);

        // Assert
        $this->assertSame('/media/jane-doe.webp', $actual['photoUrl']);
    }

    public function testItSerializesTeacherIntroVideoAsVideoUrl(): void
    {
        // Arrange
        $this->user->intro_video = '/media/jane-doe-intro.mp4';

        // Act
        $actual = (new TeacherProfileResource($this->user))->resolve($this->request);

        // Assert
        $this->assertSame('/media/jane-doe-intro.mp4', $actual['videoUrl']);
    }

    public function testItSerializesOnlySpecificFields(): void
    {
        // Arrange
        $expected = [
            'firstName',
            'lastName',
            'bio',
            'photoUrl',
            'videoUrl',
        ];

        // Act
        $actual = (new TeacherProfileResource($this->user))->resolve($this->request);

        // Assert
        $this->assertSame($expected, array_keys($actual));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use App\Exceptions\InvalidCredentials;
use Tests\Unit\UnitTestCase;

final class InvalidCredentialsTest extends UnitTestCase
{
    public function testItHasTheRightTranslationKey(): void
    {
        // Act
        $actual = (new InvalidCredentials())->translationKey;

        // Assert
        $this->assertSame('auth.failed', $actual);
    }
}

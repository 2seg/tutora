<?php

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use App\Exceptions\CalendarConnectionFailed;
use Tests\Unit\UnitTestCase;

final class CalendarConnectionFailedTest extends UnitTestCase
{
    public function testItHasADefaultTranslationKey(): void
    {
        // Act
        $actual = new CalendarConnectionFailed();

        // Assert
        $this->assertSame('settings.google.errors.connection_failed', $actual->translationKey);
    }

    public function testItAcceptsAnotherTranslationKey(): void
    {
        // Act
        $actual = new CalendarConnectionFailed('another.key');

        // Assert
        $this->assertSame('another.key', $actual->translationKey);
    }
}

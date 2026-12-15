<?php

declare(strict_types=1);

namespace Tests\Unit\Exceptions;

use App\Exceptions\UnknownCalendar;
use Tests\Unit\UnitTestCase;

final class UnknownCalendarTest extends UnitTestCase
{
    public function testItHasADefaultTranslationKey(): void
    {
        // Act
        $actual = new UnknownCalendar();

        // Assert
        $this->assertSame('settings.google.errors.unknown_calendar', $actual->translationKey);
    }

    public function testItAcceptsAnotherTranslationKey(): void
    {
        // Act
        $actual = new UnknownCalendar('another.key');

        // Assert
        $this->assertSame('another.key', $actual->translationKey);
    }
}

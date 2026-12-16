<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Event;
use App\Models\Lesson;
use LogicException;
use Tests\Unit\UnitTestCase;

final class EventTest extends UnitTestCase
{
    public function testItGetsItsLesson(): void
    {
        // Arrange
        $lesson = new Lesson();
        $event = new Event();
        $event->setRelation('lesson', $lesson);

        // Act
        $actual = $event->getLessonOrFail();

        // Assert
        $this->assertSame($lesson, $actual);
    }

    public function testItFailsToGetItsLessonWhenItHasNone(): void
    {
        // Assert
        $this->expectException(LogicException::class);

        // Arrange
        $event = new Event();
        $event->setRelation('lesson', null);

        // Act
        $event->getLessonOrFail();
    }
}

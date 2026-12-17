<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs;

use App\Jobs\CreateGoogleCalendarEventJob;
use App\Models\Event;
use Tests\Unit\UnitTestCase;

final class CreateGoogleCalendarEventJobTest extends UnitTestCase
{
    public function testItRunsOnTheCalendarQueue(): void
    {
        // Act
        $job = new CreateGoogleCalendarEventJob(new Event());

        // Assert
        $this->assertSame('calendar', $job->queue);
    }
}

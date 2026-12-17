<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs;

use App\Jobs\UpdateGoogleCalendarEventJob;
use App\Models\Event;
use Tests\Unit\UnitTestCase;

final class UpdateGoogleCalendarEventJobTest extends UnitTestCase
{
    public function testItRunsOnTheCalendarQueue(): void
    {
        // Act
        $job = new UpdateGoogleCalendarEventJob(new Event());

        // Assert
        $this->assertSame('calendar', $job->queue);
    }
}

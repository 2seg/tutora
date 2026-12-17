<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs;

use App\Jobs\DeleteGoogleCalendarEventJob;
use App\Models\Event;
use Tests\Unit\UnitTestCase;

final class DeleteGoogleCalendarEventJobTest extends UnitTestCase
{
    public function testItRunsOnTheCalendarQueue(): void
    {
        // Act
        $job = new DeleteGoogleCalendarEventJob(new Event());

        // Assert
        $this->assertSame('calendar', $job->queue);
    }
}

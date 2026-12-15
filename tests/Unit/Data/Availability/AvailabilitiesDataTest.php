<?php

declare(strict_types=1);

namespace Tests\Unit\Data\Availability;

use App\Data\Availability\AvailabilitiesData;
use App\Data\Availability\AvailabilityData;
use Tests\Unit\UnitTestCase;

final class AvailabilitiesDataTest extends UnitTestCase
{
    public function testItReturnsAnEmptyArrayIfNoAvailabilityDataIsSent(): void
    {
        // Act
        $actual = (new AvailabilitiesData())->toRows();

        // Assert
        $this->assertSame([], $actual);
    }

    public function testItReturnsAnArrayWithSpecificFields(): void
    {
        // Arrange
        $availabilitiesData = new AvailabilitiesData(
            new AvailabilityData(1, '09:00', '09:50'),
            new AvailabilityData(2, '09:00', '09:50')
        );

        // Act
        $actual = $availabilitiesData->toRows();

        // Assert
        $this->assertNotEmpty($actual);
        $this->assertSame(['day_of_week', 'start_time', 'end_time'], array_keys($actual[0]));
    }
}

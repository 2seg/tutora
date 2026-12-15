<?php

declare(strict_types=1);

namespace App\Data\Availability;

final readonly class AvailabilitiesData
{
    /** @var array<AvailabilityData> */
    private array $availabilities;

    public function __construct(AvailabilityData ...$availabilities)
    {
        $this->availabilities = $availabilities;
    }

    /** @return array<array{day_of_week: int, start_time: string, end_time: string}> */
    public function toRows(): array
    {
        return array_map(
            fn(AvailabilityData $availabilityData) => [
                'day_of_week' => $availabilityData->dayOfWeek,
                'start_time' => $availabilityData->startTime,
                'end_time' => $availabilityData->endTime,
            ],
            $this->availabilities,
        );
    }
}

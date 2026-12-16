<?php

declare(strict_types=1);

namespace App\Data\Calendar;

final readonly class CreatedCalendarEventData
{
    public function __construct(
        public string $id,
        public ?string $meetingUrl,
    ) {}
}

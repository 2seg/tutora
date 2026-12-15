<?php

declare(strict_types=1);

namespace App\Data\Calendar;

use App\Enums\CalendarEventColor;
use Carbon\CarbonImmutable;

final readonly class CalendarEventData
{
    public function __construct(
        public string $title,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public string $description,
        public ?string $attendeeEmail,
        public CalendarEventColor $color,
        public bool $withMeeting,
    ) {}
}

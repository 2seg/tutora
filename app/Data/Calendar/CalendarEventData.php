<?php

declare(strict_types=1);

namespace App\Data\Calendar;

interface CalendarEventData
{
    /** @return array<string, mixed> */
    public function toArray(): array;
}

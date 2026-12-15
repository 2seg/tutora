<?php

declare(strict_types=1);

namespace App\Data\Calendar;

final readonly class CalendarData
{
    public function __construct(
        public string $id,
        public string $name,
    ) {}
}

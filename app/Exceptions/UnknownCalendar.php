<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class UnknownCalendar extends RuntimeException
{
    public function __construct(public readonly string $translationKey = 'settings.google.errors.unknown_calendar')
    {
        parent::__construct($translationKey);
    }
}

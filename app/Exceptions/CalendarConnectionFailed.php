<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class CalendarConnectionFailed extends RuntimeException
{
    public function __construct(public readonly string $translationKey = 'settings.google.errors.connection_failed')
    {
        parent::__construct($translationKey);
    }
}

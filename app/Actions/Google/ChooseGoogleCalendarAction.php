<?php

declare(strict_types=1);

namespace App\Actions\Google;

use App\Exceptions\UnknownCalendar;
use App\Models\User;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;

final readonly class ChooseGoogleCalendarAction
{
    public function __construct(
        private CalendarGateway $calendarGateway,
        private GoogleAccountRepository $googleAccountRepository,
    ) {}

    public function handle(User $user, string $calendarId): void
    {
        $googleAccount = $this->googleAccountRepository->getFromUser($user);

        if (!$this->calendarGateway->getOwnedCalendars($googleAccount->refresh_token)->contains('id', $calendarId)) {
            throw new UnknownCalendar();
        }

        $this->googleAccountRepository->updateCalendar($googleAccount, $calendarId);
    }
}

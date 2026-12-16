<?php

declare(strict_types=1);

namespace App\Actions\Google;

use App\Models\User;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;

final readonly class DisconnectGoogleAccountAction
{
    public function __construct(
        private CalendarGateway $calendarGateway,
        private GoogleAccountRepository $googleAccountRepository,
    ) {}

    public function handle(User $user): void
    {
        $googleAccount = $this->googleAccountRepository->getFromUser($user);

        $this->calendarGateway->revokeAccess($googleAccount->refresh_token);
        $this->googleAccountRepository->delete($googleAccount);
    }
}

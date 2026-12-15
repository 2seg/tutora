<?php

declare(strict_types=1);

namespace App\Actions\Google;

use App\Models\User;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;

final readonly class ConnectGoogleAccountAction
{
    public function __construct(
        private CalendarGateway $calendarGateway,
        private GoogleAccountRepository $googleAccountRepository,
    ) {}

    public function handle(User $user, string $authorizationCode): void
    {
        $refreshToken = $this->calendarGateway->exchangeCodeForRefreshToken($authorizationCode);

        $this->googleAccountRepository->storeForUser($user, $refreshToken);
    }
}

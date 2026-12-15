<?php

declare(strict_types=1);

namespace App\Actions\Google;

use App\Exceptions\CalendarConnectionFailed;
use App\Models\User;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;
use Illuminate\Contracts\Session\Session;

final readonly class ConnectGoogleAccountAction
{
    public function __construct(
        private CalendarGateway $calendarGateway,
        private GoogleAccountRepository $googleAccountRepository,
        private Session $session,
    ) {}

    public function handle(User $user, string $state, string $authorizationCode, string $error): void
    {
        $this->ensureStateMatchesSession($state);
        $this->ensureAccessWasGranted($authorizationCode, $error);

        $refreshToken = $this->calendarGateway->exchangeCodeForRefreshToken($authorizationCode);

        $this->googleAccountRepository->storeForUser($user, $refreshToken);
    }

    private function ensureStateMatchesSession(string $state): void
    {
        $expectedState = $this->session->pull('google_oauth_state');

        if ($expectedState === null || !hash_equals($expectedState, $state)) {
            throw new CalendarConnectionFailed();
        }
    }

    private function ensureAccessWasGranted(string $authorizationCode, string $error): void
    {
        if ($error === 'access_denied') {
            throw new CalendarConnectionFailed('settings.google.errors.access_denied');
        }

        if ($authorizationCode === '') {
            throw new CalendarConnectionFailed();
        }
    }
}

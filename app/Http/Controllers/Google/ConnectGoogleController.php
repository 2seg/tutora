<?php

declare(strict_types=1);

namespace App\Http\Controllers\Google;

use App\Services\Calendar\CalendarGateway;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Str;

final readonly class ConnectGoogleController
{
    public function __construct(
        private CalendarGateway $calendarGateway,
        private Redirector $redirector,
        private Session $session,
    ) {}

    public function __invoke(): RedirectResponse
    {
        $state = Str::random(40);
        $this->session->put('google_oauth_state', $state);

        return $this->redirector->away($this->calendarGateway->getAuthorizationUrl($state));
    }
}

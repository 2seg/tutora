<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;
use Illuminate\Http\Request;
use Inertia\Response;
use Inertia\ResponseFactory;

final readonly class ShowSettingsController
{
    public function __construct(
        private ResponseFactory $inertia,
        private CalendarGateway $calendarGateway,
        private GoogleAccountRepository $googleAccountRepository,
    ) {}

    public function __invoke(Request $request): Response
    {
        $googleAccount = $this->googleAccountRepository->findFromUser($request->user());

        if ($googleAccount === null) {
            return $this->inertia->render('teacher/Settings', ['isGoogleConnected' => false]);
        }

        return $this->inertia->render('teacher/Settings', [
            'isGoogleConnected' => true,
            'selectedCalendarId' => $googleAccount->calendar_id,
            'calendars' => $this->inertia->defer(
                fn() => $this->calendarGateway->getOwnedCalendars($googleAccount->refresh_token),
                rescue: true,
            ),
        ]);
    }
}

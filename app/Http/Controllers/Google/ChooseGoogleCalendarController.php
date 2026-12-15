<?php

declare(strict_types=1);

namespace App\Http\Controllers\Google;

use App\Actions\Google\ChooseGoogleCalendarAction;
use App\Http\Requests\ChooseGoogleCalendarRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class ChooseGoogleCalendarController
{
    public function __construct(
        private ChooseGoogleCalendarAction $chooseGoogleCalendar,
        private Redirector $redirector,
    ) {}

    public function __invoke(ChooseGoogleCalendarRequest $chooseGoogleCalendarRequest): RedirectResponse
    {
        $this->chooseGoogleCalendar->handle(
            $chooseGoogleCalendarRequest->user(),
            $chooseGoogleCalendarRequest->validated('calendar_id'),
        );

        return $this->redirector->route('settings');
    }
}

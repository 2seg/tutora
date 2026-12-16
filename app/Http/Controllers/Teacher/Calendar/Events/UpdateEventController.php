<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher\Calendar\Events;

use App\Actions\Event\UpdateEventAction;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class UpdateEventController
{
    public function __construct(
        private Gate $gate,
        private Redirector $redirector,
        private UrlGenerator $urlGenerator,
        private UpdateEventAction $updateEvent,
    ) {}

    public function __invoke(UpdateEventRequest $updateEventRequest, Event $event): RedirectResponse
    {
        $this->gate->authorize('update', $event);

        $this->updateEvent->handle($event, $updateEventRequest->toEventData());

        return $this->redirector->back(fallback: $this->urlGenerator->route('teacher.calendar.show'));
    }
}

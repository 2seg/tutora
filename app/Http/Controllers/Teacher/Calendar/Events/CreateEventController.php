<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher\Calendar\Events;

use App\Actions\Event\CreateEventAction;
use App\Http\Requests\CreateEventRequest;
use App\Models\Event;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class CreateEventController
{
    public function __construct(
        private Gate $gate,
        private Redirector $redirector,
        private UrlGenerator $urlGenerator,
        private CreateEventAction $createEvent,
    ) {}

    public function __invoke(CreateEventRequest $createEventRequest): RedirectResponse
    {
        $this->gate->authorize('create', [Event::class, $createEventRequest->toEventData()]);

        $this->createEvent->handle($createEventRequest->user(), $createEventRequest->toEventData());

        return $this->redirector->back(fallback: $this->urlGenerator->route('teacher.calendar.show'));
    }
}

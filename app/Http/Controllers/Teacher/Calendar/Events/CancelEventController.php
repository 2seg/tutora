<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher\Calendar\Events;

use App\Actions\Event\CancelEventAction;
use App\Models\Event;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class CancelEventController
{
    public function __construct(
        private Gate $gate,
        private Redirector $redirector,
        private UrlGenerator $urlGenerator,
        private CancelEventAction $cancelEvent,
    ) {}

    public function __invoke(Event $event): RedirectResponse
    {
        $this->gate->authorize('cancel', $event);

        $this->cancelEvent->handle($event);

        return $this->redirector->back(fallback: $this->urlGenerator->route('teacher.calendar.show'));
    }
}

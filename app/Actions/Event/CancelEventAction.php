<?php

declare(strict_types=1);

namespace App\Actions\Event;

use App\Jobs\DeleteGoogleCalendarEventJob;
use App\Models\Event;
use App\Repositories\Event\EventRepository;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class CancelEventAction
{
    public function __construct(
        private EventRepository $eventRepository,
        private Dispatcher $dispatcher,
    ) {}

    public function handle(Event $event): void
    {
        $this->eventRepository->cancel($event);

        $this->dispatcher->dispatch(new DeleteGoogleCalendarEventJob($event));
    }
}

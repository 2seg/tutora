<?php

declare(strict_types=1);

namespace App\Actions\Event;

use App\Jobs\UpdateGoogleCalendarEventJob;
use App\Models\Event;
use App\Repositories\Event\EventRepository;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class PlanEventAction
{
    public function __construct(
        private EventRepository $eventRepository,
        private Dispatcher $dispatcher,
    ) {}

    public function handle(Event $event): void
    {
        $this->eventRepository->plan($event);

        $this->dispatcher->dispatch(new UpdateGoogleCalendarEventJob($event));
    }
}

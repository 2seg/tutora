<?php

declare(strict_types=1);

namespace App\Actions\Event;

use App\Data\Event\UpdateEventData;
use App\Enums\EventType;
use App\Jobs\UpdateGoogleCalendarEventJob;
use App\Models\Event;
use App\Repositories\Event\EventRepository;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class UpdateEventAction
{
    public function __construct(
        private EventRepository $eventRepository,
        private Dispatcher $dispatcher,
    ) {}

    public function handle(Event $event, UpdateEventData $updateEventData): void
    {
        $this->eventRepository->update($event, $updateEventData);

        if ($event->type === EventType::Lesson) {
            $this->dispatcher->dispatch(new UpdateGoogleCalendarEventJob($event));
        }
    }
}

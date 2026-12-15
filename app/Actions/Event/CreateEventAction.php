<?php

declare(strict_types=1);

namespace App\Actions\Event;

use App\Data\Event\CreateEventData;
use App\Enums\EventType;
use App\Jobs\CreateGoogleCalendarEventJob;
use App\Models\User;
use App\Repositories\Event\EventRepository;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class CreateEventAction
{
    public function __construct(
        private EventRepository $eventRepository,
        private Dispatcher $dispatcher,
    ) {}

    public function handle(User $user, CreateEventData $createEventData): void
    {
        $event = $this->eventRepository->storeForUser($user, $createEventData);

        if ($event->type === EventType::Lesson) {
            $this->dispatcher->dispatch(new CreateGoogleCalendarEventJob($event));
        }
    }
}

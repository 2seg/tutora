<?php

declare(strict_types=1);

namespace App\Actions\Google;

use App\Models\Event;
use App\Repositories\Event\EventRepository;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;

final readonly class DeleteGoogleCalendarEventAction
{
    public function __construct(
        private CalendarGateway $calendarGateway,
        private GoogleAccountRepository $googleAccountRepository,
        private EventRepository $eventRepository,
    ) {}

    public function handle(Event $event): void
    {
        $googleEventId = $event->lesson?->google_event_id;
        $googleAccount = $this->googleAccountRepository->findWithChosenCalendarFromUser($event->user);

        if ($googleEventId === null || $googleAccount?->calendar_id === null) {
            return;
        }

        $this->calendarGateway->deleteEvent(
            $googleAccount->refresh_token,
            $googleAccount->calendar_id,
            $googleEventId,
        );

        $this->eventRepository->unlinkFromCalendarEvent($event);
    }
}

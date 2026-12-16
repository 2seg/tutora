<?php

declare(strict_types=1);

namespace App\Actions\Google;

use App\Models\Event;
use App\Repositories\Event\EventRepository;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarEventDataFactory;
use App\Services\Calendar\CalendarGateway;

final readonly class UpdateGoogleCalendarEventAction
{
    public function __construct(
        private CalendarGateway $calendarGateway,
        private GoogleAccountRepository $googleAccountRepository,
        private EventRepository $eventRepository,
        private CalendarEventDataFactory $calendarEventDataFactory,
    ) {}

    public function handle(Event $event): void
    {
        $lesson = $event->lesson;
        $googleAccount = $this->googleAccountRepository->findWithChosenCalendarFromUser($event->user);

        if ($lesson?->google_event_id === null || $googleAccount?->calendar_id === null) {
            return;
        }

        $meetingUrl = $this->calendarGateway->updateEvent(
            $googleAccount->refresh_token,
            $googleAccount->calendar_id,
            $lesson->google_event_id,
            $this->calendarEventDataFactory->make($event, $lesson),
        );

        if ($meetingUrl !== null) {
            $this->eventRepository->updateMeetingUrl($event, $meetingUrl);
        }
    }
}

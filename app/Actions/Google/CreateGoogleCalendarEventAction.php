<?php

declare(strict_types=1);

namespace App\Actions\Google;

use App\Enums\LessonStatus;
use App\Models\Event;
use App\Repositories\Event\EventRepository;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;
use App\Services\Calendar\LessonCalendarEventBuilder;

final readonly class CreateGoogleCalendarEventAction
{
    public function __construct(
        private CalendarGateway $calendarGateway,
        private GoogleAccountRepository $googleAccountRepository,
        private EventRepository $eventRepository,
        private LessonCalendarEventBuilder $lessonCalendarEventBuilder,
    ) {}

    public function handle(Event $event): void
    {
        $lesson = $event->lesson;
        $googleAccount = $this->googleAccountRepository->findFromUser($event->user);

        if ($lesson === null || $lesson->status === LessonStatus::Cancelled) {
            return;
        }

        if ($googleAccount?->calendar_id === null) {
            return;
        }

        $createdEvent = $this->calendarGateway->createEvent(
            $googleAccount->refresh_token,
            $googleAccount->calendar_id,
            $this->lessonCalendarEventBuilder->build($event, $lesson),
        );

        $this->eventRepository->linkToCalendarEvent($event, $createdEvent);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Calendar;

use App\Data\Calendar\CalendarEventData;
use App\Enums\GoogleCalendarEventColor;
use App\Enums\LessonStatus;
use Google\Service\Calendar\Event as GoogleEvent;
use Illuminate\Support\Str;

final readonly class GoogleEventFactory
{
    public function make(CalendarEventData $calendarEvent): GoogleEvent
    {
        return new GoogleEvent([
            'summary' => $calendarEvent->title,
            'description' => $calendarEvent->description,
            'colorId' => $this->getColorFor($calendarEvent->status)?->value,
            'start' => ['dateTime' => $calendarEvent->startsAt->utc()->toRfc3339String()],
            'end' => ['dateTime' => $calendarEvent->endsAt->utc()->toRfc3339String()],
            'attendees' => $calendarEvent->attendeeEmail === null ? [] : [['email' => $calendarEvent->attendeeEmail]],
            ...($calendarEvent->withMeeting ? ['conferenceData' => $this->buildMeetingRequest()] : []),
        ]);
    }

    private function getColorFor(LessonStatus $status): ?GoogleCalendarEventColor
    {
        return match ($status) {
            LessonStatus::Requested => GoogleCalendarEventColor::Grape,
            LessonStatus::Planned => GoogleCalendarEventColor::Flamingo,
            LessonStatus::Cancelled => null,
        };
    }

    /** @return array{createRequest: array{requestId: string, conferenceSolutionKey: array{type: string}}} */
    private function buildMeetingRequest(): array
    {
        return [
            'createRequest' => [
                'requestId' => Str::uuid()->toString(),
                'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
            ],
        ];
    }
}

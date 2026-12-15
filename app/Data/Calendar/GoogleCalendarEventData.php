<?php

declare(strict_types=1);

namespace App\Data\Calendar;

use App\Enums\GoogleCalendarEventColor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final readonly class GoogleCalendarEventData implements CalendarEventData
{
    public function __construct(
        public string $title,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public string $description,
        public ?string $attendeeEmail,
        public GoogleCalendarEventColor $color,
        public bool $withMeeting,
    ) {}

    public function toArray(): array
    {
        return [
            'summary' => $this->title,
            'description' => $this->description,
            'colorId' => $this->color->value,
            'start' => ['dateTime' => $this->startsAt->utc()->toRfc3339String()],
            'end' => ['dateTime' => $this->endsAt->utc()->toRfc3339String()],
            'attendees' => $this->attendeeEmail === null ? [] : [['email' => $this->attendeeEmail]],
            ...($this->withMeeting ? ['conferenceData' => $this->buildMeetingRequest()] : []),
        ];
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

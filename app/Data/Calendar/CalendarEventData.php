<?php

declare(strict_types=1);

namespace App\Data\Calendar;

use App\Enums\CalendarEventColor;
use Carbon\CarbonImmutable;
use Google\Service\Calendar\Event as GoogleEvent;
use Illuminate\Support\Str;

final readonly class CalendarEventData
{
    public function __construct(
        public string $title,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public string $description,
        public ?string $attendeeEmail,
        public CalendarEventColor $color,
        public bool $withMeeting,
    ) {}

    public function toGoogleEvent(): GoogleEvent
    {
        return new GoogleEvent([
            'summary' => $this->title,
            'description' => $this->description,
            'colorId' => $this->color->value,
            'start' => ['dateTime' => $this->startsAt->utc()->toRfc3339String()],
            'end' => ['dateTime' => $this->endsAt->utc()->toRfc3339String()],
            'attendees' => $this->attendeeEmail === null ? [] : [['email' => $this->attendeeEmail]],
            ...($this->withMeeting ? ['conferenceData' => $this->buildMeetingRequest()] : []),
        ]);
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

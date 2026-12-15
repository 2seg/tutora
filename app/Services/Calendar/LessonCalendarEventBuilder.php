<?php

declare(strict_types=1);

namespace App\Services\Calendar;

use App\Data\Calendar\GoogleCalendarEventData;
use App\Enums\GoogleCalendarEventColor;
use App\Enums\LessonStatus;
use App\Models\Event;
use App\Models\Lesson;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Contracts\Translation\Translator;

final readonly class LessonCalendarEventBuilder
{
    public function __construct(
        private UrlGenerator $urlGenerator,
        private Translator $translator,
    ) {}

    public function build(Event $event, Lesson $lesson, GoogleCalendarEventColor $color): GoogleCalendarEventData
    {
        return new GoogleCalendarEventData(
            title: $lesson->title,
            startsAt: $event->starts_at->toImmutable(),
            endsAt: $event->ends_at->toImmutable(),
            description: $this->describe($event, $lesson),
            attendeeEmail: $lesson->student->email,
            color: $color,
            withMeeting: $lesson->status === LessonStatus::Planned,
        );
    }

    private function describe(Event $event, Lesson $lesson): string
    {
        $student = $lesson->student;
        $studentLines = [
            $this->translate('student', ['name' => $student->full_name]),
            $student->email === null ? null : $this->translate('email', ['email' => $student->email]),
            $this->translate('phone', ['phone' => $student->phone]),
            $this->translate('status', [
                'status' => $this->translator->get("calendar.event.status.{$lesson->status->value}"),
            ]),
        ];

        return implode("\n", [
            $this->translate('open_in_tutora', ['url' => $this->getTutoraUrl($event)]),
            '',
            ...array_filter($studentLines, fn(?string $line) => $line !== null),
        ]);
    }

    private function getTutoraUrl(Event $event): string
    {
        return $this->urlGenerator->route('teacher.calendar.show', [
            'week' => $event->starts_at->toImmutable()->setTimezone($event->user->timezone)->toDateString(),
            'event' => $event->id,
        ]);
    }

    /** @param array<string, string> $replacements */
    private function translate(string $key, array $replacements): string
    {
        return $this->translator->get("calendar.event.google_event.{$key}", $replacements);
    }
}

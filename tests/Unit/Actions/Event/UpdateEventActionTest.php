<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Event;

use App\Actions\Event\UpdateEventAction;
use App\Data\Event\UpdateEventData;
use App\Enums\EventType;
use App\Jobs\UpdateGoogleCalendarEventJob;
use App\Models\Event;
use App\Repositories\Event\EventRepository;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\Dispatcher;
use Mockery;
use Mockery\MockInterface;
use Tests\Unit\UnitTestCase;

final class UpdateEventActionTest extends UnitTestCase
{
    private readonly EventRepository&MockInterface $eventRepository;
    private readonly Dispatcher&MockInterface $dispatcher;
    private readonly UpdateEventAction $updateEvent;

    protected function setUp(): void
    {
        $this->eventRepository = Mockery::spy(EventRepository::class);
        $this->dispatcher = Mockery::spy(Dispatcher::class);
        $this->updateEvent = new UpdateEventAction($this->eventRepository, $this->dispatcher);
    }

    public function testItUpdatesTheEvent(): void
    {
        // Arrange
        $event = $this->makeEvent(EventType::Lesson);
        $updateEventData = UpdateEventData::forLesson('Conversation practice');

        // Act
        $this->updateEvent->handle($event, $updateEventData);

        // Assert
        $this->eventRepository->shouldHaveReceived('update')->once()->with($event, $updateEventData);
    }

    public function testItSyncsALessonToTheGoogleCalendar(): void
    {
        // Arrange
        $event = $this->makeEvent(EventType::Lesson);

        // Act
        $this->updateEvent->handle($event, UpdateEventData::forLesson('Conversation practice'));

        // Assert
        $this->dispatcher->shouldHaveReceived('dispatch')
            ->once()
            ->with(Mockery::on(
                fn(mixed $job) => $job instanceof UpdateGoogleCalendarEventJob && $job->event === $event,
            ));
    }

    public function testItDoesNotSyncATimeOffToTheGoogleCalendar(): void
    {
        // Arrange
        $updateEventData = UpdateEventData::forTimeOff(
            CarbonImmutable::parse('2026-12-16 10:00:00'),
            CarbonImmutable::parse('2026-12-16 11:00:00'),
        );

        // Act
        $this->updateEvent->handle($this->makeEvent(EventType::TimeOff), $updateEventData);

        // Assert
        $this->dispatcher->shouldNotHaveReceived('dispatch');
    }

    private function makeEvent(EventType $type): Event
    {
        $event = new Event();
        $event->type = $type;

        return $event;
    }
}

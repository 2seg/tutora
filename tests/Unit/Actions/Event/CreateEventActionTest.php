<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Event;

use App\Actions\Event\CreateEventAction;
use App\Data\Event\CreateEventData;
use App\Enums\EventType;
use App\Jobs\CreateGoogleCalendarEventJob;
use App\Models\Event;
use App\Models\User;
use App\Repositories\Event\EventRepository;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\Dispatcher;
use Mockery;
use Mockery\MockInterface;
use Tests\Unit\UnitTestCase;

final class CreateEventActionTest extends UnitTestCase
{
    private readonly EventRepository|MockInterface $eventRepository;
    private readonly Dispatcher|MockInterface $dispatcher;
    private readonly CreateEventAction $createEvent;

    protected function setUp(): void
    {
        $this->eventRepository = Mockery::mock(EventRepository::class);
        $this->dispatcher = Mockery::mock(Dispatcher::class);
        $this->createEvent = new CreateEventAction($this->eventRepository, $this->dispatcher);
    }

    public function testItStoresTheEvent(): void
    {
        // Arrange
        $user = new User();
        $createEventData = $this->makeCreateEventData(EventType::TimeOff);

        // Assert
        $this->eventRepository->shouldReceive('storeForUser')
            ->once()
            ->with($user, $createEventData)
            ->andReturn($this->makeEvent(EventType::TimeOff));

        // Act
        $this->createEvent->handle($user, $createEventData);
    }

    public function testItSyncsALessonToTheGoogleCalendar(): void
    {
        // Arrange
        $event = $this->makeEvent(EventType::Lesson);
        $this->eventRepository->shouldReceive('storeForUser')->andReturn($event);

        // Assert
        $this->dispatcher->shouldReceive('dispatch')
            ->once()
            ->with(Mockery::on(
                fn(mixed $job) => $job instanceof CreateGoogleCalendarEventJob && $job->event === $event,
            ));

        // Act
        $this->createEvent->handle(new User(), $this->makeCreateEventData(EventType::Lesson));
    }

    public function testItDoesNotSyncATimeOffToTheGoogleCalendar(): void
    {
        // Arrange
        $this->eventRepository->shouldReceive('storeForUser')->andReturn($this->makeEvent(EventType::TimeOff));

        // Assert
        $this->dispatcher->shouldNotReceive('dispatch');

        // Act
        $this->createEvent->handle(new User(), $this->makeCreateEventData(EventType::TimeOff));
    }

    private function makeEvent(EventType $type): Event
    {
        $event = new Event();
        $event->type = $type;

        return $event;
    }

    private function makeCreateEventData(EventType $type): CreateEventData
    {
        return new CreateEventData(
            $type,
            CarbonImmutable::parse('2026-12-16 10:00:00'),
            CarbonImmutable::parse('2026-12-16 11:00:00'),
        );
    }
}

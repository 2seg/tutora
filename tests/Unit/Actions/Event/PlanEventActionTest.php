<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Event;

use App\Actions\Event\PlanEventAction;
use App\Jobs\UpdateGoogleCalendarEventJob;
use App\Models\Event;
use App\Repositories\Event\EventRepository;
use Illuminate\Contracts\Bus\Dispatcher;
use Mockery;
use Mockery\MockInterface;
use Tests\Unit\UnitTestCase;

final class PlanEventActionTest extends UnitTestCase
{
    private readonly EventRepository|MockInterface $eventRepository;
    private readonly Dispatcher|MockInterface $dispatcher;
    private readonly PlanEventAction $planEvent;

    protected function setUp(): void
    {
        $this->eventRepository = Mockery::spy(EventRepository::class);
        $this->dispatcher = Mockery::spy(Dispatcher::class);
        $this->planEvent = new PlanEventAction($this->eventRepository, $this->dispatcher);
    }

    public function testItPlansTheEvent(): void
    {
        // Arrange
        $event = new Event();

        // Act
        $this->planEvent->handle($event);

        // Assert
        $this->eventRepository->shouldHaveReceived('plan')->once()->with($event);
    }

    public function testItSyncsTheLessonToTheGoogleCalendar(): void
    {
        // Arrange
        $event = new Event();

        // Act
        $this->planEvent->handle($event);

        // Assert
        $this->dispatcher->shouldHaveReceived('dispatch')
            ->once()
            ->with(Mockery::on(
                fn(mixed $job) => $job instanceof UpdateGoogleCalendarEventJob && $job->event === $event,
            ));
    }
}

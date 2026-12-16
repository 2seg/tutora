<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Event;

use App\Actions\Event\CancelEventAction;
use App\Jobs\DeleteGoogleCalendarEventJob;
use App\Models\Event;
use App\Repositories\Event\EventRepository;
use Illuminate\Contracts\Bus\Dispatcher;
use Mockery;
use Mockery\MockInterface;
use Tests\Unit\UnitTestCase;

final class CancelEventActionTest extends UnitTestCase
{
    private readonly EventRepository&MockInterface $eventRepository;
    private readonly Dispatcher&MockInterface $dispatcher;
    private readonly CancelEventAction $cancelEvent;

    protected function setUp(): void
    {
        $this->eventRepository = Mockery::spy(EventRepository::class);
        $this->dispatcher = Mockery::spy(Dispatcher::class);
        $this->cancelEvent = new CancelEventAction($this->eventRepository, $this->dispatcher);
    }

    public function testItCancelsTheEvent(): void
    {
        // Arrange
        $event = new Event();

        // Act
        $this->cancelEvent->handle($event);

        // Assert
        $this->eventRepository->shouldHaveReceived('cancel')->once()->with($event);
    }

    public function testItDeletesTheLessonFromTheGoogleCalendar(): void
    {
        // Arrange
        $event = new Event();

        // Act
        $this->cancelEvent->handle($event);

        // Assert
        $this->dispatcher->shouldHaveReceived('dispatch')
            ->once()
            ->with(Mockery::on(
                fn(mixed $job) => $job instanceof DeleteGoogleCalendarEventJob && $job->event === $event,
            ));
    }
}

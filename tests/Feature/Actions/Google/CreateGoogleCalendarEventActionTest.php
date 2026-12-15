<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\Google;

use App\Actions\Google\CreateGoogleCalendarEventAction;
use App\Data\Calendar\CalendarEventData;
use App\Data\Calendar\CreatedCalendarEventData;
use App\Enums\CalendarEventColor;
use App\Enums\LessonStatus;
use App\Models\Event;
use App\Models\GoogleAccount;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Mockery;
use Mockery\MockInterface;
use Tests\Feature\FeatureTestCase;

final class CreateGoogleCalendarEventActionTest extends FeatureTestCase
{
    private readonly CalendarGateway|MockInterface $calendarGateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calendarGateway = $this->mock(CalendarGateway::class);
    }

    public function testItCreatesTheEventInTheChosenCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id, LessonStatus::Requested);

        // Assert
        $this->calendarGateway->shouldReceive('createEvent')
            ->once()
            ->with(
                Mockery::on(fn(GoogleAccount $actual) => $actual->is($googleAccount)),
                'lessons-calendar',
                Mockery::on(fn(CalendarEventData $actual) => $actual->color === CalendarEventColor::Grape),
            )
            ->andReturn(new CreatedCalendarEventData('google-event-id', null));

        // Act
        $this->app->make(CreateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'google_event_id' => 'google-event-id',
            'meeting_url' => null,
        ]);
    }

    public function testItSavesTheMeetingUrlOfAPlannedLesson(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id, LessonStatus::Planned);
        $this->calendarGateway->shouldReceive('createEvent')
            ->with(
                Mockery::any(),
                Mockery::any(),
                Mockery::on(fn(CalendarEventData $actual) => $actual->color === CalendarEventColor::Flamingo),
            )
            ->andReturn(new CreatedCalendarEventData('google-event-id', 'https://meet.google.com/abc-defg-hij'));

        // Act
        $this->app->make(CreateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'google_event_id' => 'google-event-id',
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
        ]);
    }

    public function testItDoesNothingWhenGoogleIsNotConnected(): void
    {
        // Arrange
        $event = $this->makeLessonEventFor(User::factory()->create()->id, LessonStatus::Planned);

        // Assert
        $this->calendarGateway->shouldNotReceive('createEvent');

        // Act
        $this->app->make(CreateGoogleCalendarEventAction::class)->handle($event);
    }

    public function testItDoesNothingWhenNoCalendarIsChosen(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create(['calendar_id' => null]);
        $event = $this->makeLessonEventFor($googleAccount->user_id, LessonStatus::Planned);

        // Assert
        $this->calendarGateway->shouldNotReceive('createEvent');

        // Act
        $this->app->make(CreateGoogleCalendarEventAction::class)->handle($event);
    }

    public function testItDoesNothingForACancelledLesson(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id, LessonStatus::Cancelled);

        // Assert
        $this->calendarGateway->shouldNotReceive('createEvent');

        // Act
        $this->app->make(CreateGoogleCalendarEventAction::class)->handle($event);
    }

    public function testItDoesNothingForATimeOff(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create(['calendar_id' => 'lessons-calendar']);
        $event = Event::factory()->timeOff()->create(['user_id' => $googleAccount->user_id]);

        // Assert
        $this->calendarGateway->shouldNotReceive('createEvent');

        // Act
        $this->app->make(CreateGoogleCalendarEventAction::class)->handle($event);
    }

    private function makeLessonEventFor(int $userId, LessonStatus $status): Event
    {
        return Event::factory()
            ->hasLesson(['status' => $status, 'meeting_url' => null])
            ->create(['user_id' => $userId]);
    }
}

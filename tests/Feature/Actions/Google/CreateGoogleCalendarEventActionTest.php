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

        $this->calendarGateway = $this->spy(CalendarGateway::class);
    }

    public function testItCreatesTheEventInTheChosenCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id, LessonStatus::Requested);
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

        // Act
        $this->app->make(CreateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('createEvent');
    }

    public function testItDoesNothingWhenNoCalendarIsChosen(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create(['calendar_id' => null]);
        $event = $this->makeLessonEventFor($googleAccount->user_id, LessonStatus::Planned);

        // Act
        $this->app->make(CreateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('createEvent');
    }

    public function testItDoesNothingForACancelledLesson(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id, LessonStatus::Cancelled);

        // Act
        $this->app->make(CreateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('createEvent');
    }

    public function testItDoesNothingForATimeOff(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->create(['calendar_id' => 'lessons-calendar']);
        $event = Event::factory()->timeOff()->create(['user_id' => $googleAccount->user_id]);

        // Act
        $this->app->make(CreateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('createEvent');
    }

    private function makeLessonEventFor(int $userId, LessonStatus $status): Event
    {
        return Event::factory()
            ->hasLesson(['status' => $status, 'meeting_url' => null])
            ->create(['user_id' => $userId]);
    }
}

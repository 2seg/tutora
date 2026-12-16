<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\Google;

use App\Actions\Google\UpdateGoogleCalendarEventAction;
use App\Data\Calendar\CalendarEventData;
use App\Enums\LessonStatus;
use App\Models\Event;
use App\Models\GoogleAccount;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Mockery;
use Mockery\MockInterface;
use Tests\Feature\FeatureTestCase;

final class UpdateGoogleCalendarEventActionTest extends FeatureTestCase
{
    private readonly CalendarGateway|MockInterface $calendarGateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calendarGateway = $this->spy(CalendarGateway::class);
    }

    public function testItUpdatesTheEventInTheChosenCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id, ['title' => 'Conversation practice']);

        // Act
        $this->app->make(UpdateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldHaveReceived('updateEvent')
            ->once()
            ->with(
                $googleAccount->refresh_token,
                'lessons-calendar',
                'google-event-id',
                Mockery::on(fn(CalendarEventData $actual) => $actual->title === 'Conversation practice'),
            );
    }

    public function testItSavesTheMeetingUrl(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id, ['meeting_url' => null]);
        $this->calendarGateway->shouldReceive('updateEvent')->andReturn('https://meet.google.com/abc-defg-hij');

        // Act
        $this->app->make(UpdateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
        ]);
    }

    public function testItKeepsTheMeetingUrlWhenGoogleReturnsNone(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor(
            $googleAccount->user_id,
            ['meeting_url' => 'https://meet.google.com/abc-defg-hij'],
        );
        $this->calendarGateway->shouldReceive('updateEvent')->andReturn(null);

        // Act
        $this->app->make(UpdateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->assertDatabaseHas('lessons', [
            'event_id' => $event->id,
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
        ]);
    }

    public function testItDoesNothingWhenGoogleIsNotConnected(): void
    {
        // Arrange
        $event = $this->makeLessonEventFor(User::factory()->createOne()->id);

        // Act
        $this->app->make(UpdateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('updateEvent');
    }

    public function testItDoesNothingWhenNoCalendarIsChosen(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => null]);
        $event = $this->makeLessonEventFor($googleAccount->user_id);

        // Act
        $this->app->make(UpdateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('updateEvent');
    }

    public function testItDoesNothingWhenTheLessonIsNotInTheGoogleCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id, ['google_event_id' => null]);

        // Act
        $this->app->make(UpdateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('updateEvent');
    }

    public function testItDoesNothingForATimeOff(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = Event::factory()->timeOff()->createOne(['user_id' => $googleAccount->user_id]);

        // Act
        $this->app->make(UpdateGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('updateEvent');
    }

    /** @param array<string, mixed> $lessonAttributes */
    private function makeLessonEventFor(int $userId, array $lessonAttributes = []): Event
    {
        return Event::factory()
            ->hasLesson([
                'status' => LessonStatus::Planned,
                'google_event_id' => 'google-event-id',
                ...$lessonAttributes,
            ])
            ->createOne(['user_id' => $userId]);
    }
}

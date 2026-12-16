<?php

declare(strict_types=1);

namespace Tests\Feature\Actions\Google;

use App\Actions\Google\DeleteGoogleCalendarEventAction;
use App\Enums\LessonStatus;
use App\Models\Event;
use App\Models\GoogleAccount;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Mockery\MockInterface;
use Tests\Feature\FeatureTestCase;

final class DeleteGoogleCalendarEventActionTest extends FeatureTestCase
{
    private readonly CalendarGateway&MockInterface $calendarGateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calendarGateway = $this->spy(CalendarGateway::class);
    }

    public function testItDeletesTheEventFromTheChosenCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id);

        // Act
        $this->app->make(DeleteGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldHaveReceived('deleteEvent')
            ->once()
            ->with($googleAccount->refresh_token, 'lessons-calendar', 'google-event-id');
    }

    public function testItForgetsTheGoogleEvent(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id);

        // Act
        $this->app->make(DeleteGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->assertDatabaseHas('lessons', ['event_id' => $event->id, 'google_event_id' => null]);
    }

    public function testItDoesNothingWhenGoogleIsNotConnected(): void
    {
        // Arrange
        $event = $this->makeLessonEventFor(User::factory()->createOne()->id);

        // Act
        $this->app->make(DeleteGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('deleteEvent');
    }

    public function testItDoesNothingWhenNoCalendarIsChosen(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => null]);
        $event = $this->makeLessonEventFor($googleAccount->user_id);

        // Act
        $this->app->make(DeleteGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('deleteEvent');
    }

    public function testItDoesNothingWhenTheLessonIsNotInTheGoogleCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = $this->makeLessonEventFor($googleAccount->user_id, ['google_event_id' => null]);

        // Act
        $this->app->make(DeleteGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('deleteEvent');
    }

    public function testItDoesNothingForATimeOff(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = Event::factory()->timeOff()->createOne(['user_id' => $googleAccount->user_id]);

        // Act
        $this->app->make(DeleteGoogleCalendarEventAction::class)->handle($event);

        // Assert
        $this->calendarGateway->shouldNotHaveReceived('deleteEvent');
    }

    /** @param array<string, mixed> $lessonAttributes */
    private function makeLessonEventFor(int $userId, array $lessonAttributes = []): Event
    {
        return Event::factory()
            ->hasLesson([
                'status' => LessonStatus::Cancelled,
                'google_event_id' => 'google-event-id',
                ...$lessonAttributes,
            ])
            ->createOne(['user_id' => $userId]);
    }
}

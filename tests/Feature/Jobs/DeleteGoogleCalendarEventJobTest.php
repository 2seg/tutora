<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs;

use App\Enums\LessonStatus;
use App\Jobs\DeleteGoogleCalendarEventJob;
use App\Models\Event;
use App\Models\GoogleAccount;
use App\Services\Calendar\CalendarGateway;
use Illuminate\Contracts\Bus\Dispatcher;
use Tests\Feature\FeatureTestCase;

final class DeleteGoogleCalendarEventJobTest extends FeatureTestCase
{
    public function testItDeletesTheGoogleCalendarEvent(): void
    {
        // Arrange
        $calendarGateway = $this->spy(CalendarGateway::class);
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $event = Event::factory()
            ->hasLesson(['status' => LessonStatus::Cancelled, 'google_event_id' => 'google-event-id'])
            ->createOne(['user_id' => $googleAccount->user_id]);

        // Act
        $this->app->make(Dispatcher::class)->dispatch(new DeleteGoogleCalendarEventJob($event));

        // Assert
        $calendarGateway->shouldHaveReceived('deleteEvent')->once();
    }
}

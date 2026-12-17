<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Google\UpdateGoogleCalendarEventAction;
use App\Models\Event;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

final class UpdateGoogleCalendarEventJob implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Event $event)
    {
        $this->onQueue('calendar');
    }

    public function handle(UpdateGoogleCalendarEventAction $updateGoogleCalendarEvent): void
    {
        $updateGoogleCalendarEvent->handle($this->event);
    }
}

<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Google\DeleteGoogleCalendarEventAction;
use App\Models\Event;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

final class DeleteGoogleCalendarEventJob implements ShouldQueueAfterCommit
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

    public function handle(DeleteGoogleCalendarEventAction $deleteGoogleCalendarEvent): void
    {
        $deleteGoogleCalendarEvent->handle($this->event);
    }
}

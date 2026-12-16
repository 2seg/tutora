<?php

declare(strict_types=1);

namespace App\Repositories\GoogleAccount;

use App\Models\GoogleAccount;
use App\Models\User;

final readonly class EloquentGoogleAccountRepository implements GoogleAccountRepository
{
    public function findFromUser(User $user): ?GoogleAccount
    {
        return $user->googleAccount()->first();
    }

    public function findWithChosenCalendarFromUser(User $user): ?GoogleAccount
    {
        return $user->googleAccount()->where('calendar_id', '!=', null)->first();
    }

    public function getFromUser(User $user): GoogleAccount
    {
        return $user->googleAccount()->firstOrFail();
    }

    public function storeForUser(User $user, string $refreshToken): void
    {
        $user->googleAccount()->updateOrCreate([], [
            'refresh_token' => $refreshToken,
            'calendar_id' => null,
        ]);
    }

    public function updateCalendar(GoogleAccount $googleAccount, string $calendarId): void
    {
        $googleAccount->update(['calendar_id' => $calendarId]);
    }

    public function delete(GoogleAccount $googleAccount): void
    {
        $googleAccount->delete();
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories\GoogleAccount;

use App\Models\GoogleAccount;
use App\Models\User;

interface GoogleAccountRepository
{
    public function findFromUser(User $user): ?GoogleAccount;

    public function findWithChosenCalendarFromUser(User $user): ?GoogleAccount;

    public function getFromUser(User $user): GoogleAccount;

    public function storeForUser(User $user, string $refreshToken): void;

    public function updateCalendar(GoogleAccount $googleAccount, string $calendarId): void;

    public function delete(GoogleAccount $googleAccount): void;
}

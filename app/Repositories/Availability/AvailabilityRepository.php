<?php

declare(strict_types=1);

namespace App\Repositories\Availability;

use App\Data\Availability\AvailabilitiesData;
use App\Models\Availability;
use App\Models\User;
use Illuminate\Support\Collection;

interface AvailabilityRepository
{
    /** @return Collection<int, Availability> */
    public function getAllFromUser(User $user): Collection;

    public function updateForUser(User $user, AvailabilitiesData $availabilitiesData): void;
}

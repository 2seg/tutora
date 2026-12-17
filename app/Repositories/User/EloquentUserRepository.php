<?php

declare(strict_types=1);

namespace App\Repositories\User;

use App\Models\User;

final readonly class EloquentUserRepository implements UserRepository
{
    public function findMainTeacher(): ?User
    {
        return User::query()->oldest('id')->first();
    }
}

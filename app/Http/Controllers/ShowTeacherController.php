<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\TeacherProfileResource;
use App\Models\User;
use Inertia\Response;
use Inertia\ResponseFactory;

final readonly class ShowTeacherController
{
    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(User $user): Response
    {
        return $this->inertia->render('public/Teacher', [
            'teacher' => new TeacherProfileResource($user)->resolve(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\User\UserRepository;
use Inertia\Response;
use Inertia\ResponseFactory;

final readonly class ShowHomeController
{
    public function __construct(
        private ResponseFactory $inertia,
        private UserRepository $userRepository,
    ) {}

    public function __invoke(): Response
    {
        return $this->inertia->render('public/Home', [
            'teacherSlug' => $this->userRepository->findMainTeacher()?->slug,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use Inertia\Response;
use Inertia\ResponseFactory;

final readonly class ShowLoginController
{
    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render('auth/Login');
    }
}

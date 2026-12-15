<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Repositories\GoogleAccount\GoogleAccountRepository;
use Illuminate\Http\Request;
use Inertia\Response;
use Inertia\ResponseFactory;

final readonly class ShowSettingsController
{
    public function __construct(
        private ResponseFactory $inertia,
        private GoogleAccountRepository $googleAccountRepository,
    ) {}

    public function __invoke(Request $request): Response
    {
        return $this->inertia->render('teacher/Settings', [
            'isGoogleConnected' => $this->googleAccountRepository->findFromUser($request->user()) !== null,
        ]);
    }
}

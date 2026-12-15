<?php

declare(strict_types=1);

namespace App\Http\Controllers\Google;

use App\Actions\Google\ConnectGoogleAccountAction;
use App\Exceptions\CalendarConnectionFailed;
use App\Http\Requests\GoogleCallbackRequest;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class GoogleCallbackController
{
    public function __construct(
        private ConnectGoogleAccountAction $connectGoogleAccount,
        private Redirector $redirector,
        private Translator $translator,
    ) {}

    public function __invoke(GoogleCallbackRequest $googleCallbackRequest): RedirectResponse
    {
        try {
            $this->connectGoogleAccount->handle(
                $googleCallbackRequest->user(),
                $googleCallbackRequest->getAuthorizationCode(),
            );
        } catch (CalendarConnectionFailed $exception) {
            return $this->redirector->route('settings')->withErrors([
                'google' => $this->translator->get($exception->translationKey),
            ]);
        }

        return $this->redirector->route('settings');
    }
}

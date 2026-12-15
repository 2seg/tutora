<?php

declare(strict_types=1);

namespace App\Http\Controllers\Google;

use App\Actions\Google\ConnectGoogleAccountAction;
use App\Exceptions\CalendarConnectionFailed;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

final readonly class GoogleCallbackController
{
    public function __construct(
        private ConnectGoogleAccountAction $connectGoogleAccount,
        private Redirector $redirector,
        private Translator $translator,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        try {
            $this->connectGoogleAccount->handle(
                $request->user(),
                $request->string('state')->toString(),
                $request->string('code')->toString(),
                $request->string('error')->toString(),
            );
        } catch (CalendarConnectionFailed $exception) {
            return $this->redirector->route('settings')->withErrors([
                'google' => $this->translator->get($exception->translationKey),
            ]);
        }

        return $this->redirector->route('settings');
    }
}

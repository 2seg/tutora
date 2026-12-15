<?php

declare(strict_types=1);

namespace App\Http\Controllers\Google;

use App\Actions\Google\DisconnectGoogleAccountAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;

final readonly class DisconnectGoogleController
{
    public function __construct(
        private DisconnectGoogleAccountAction $disconnectGoogleAccount,
        private Redirector $redirector,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $this->disconnectGoogleAccount->handle($request->user());

        return $this->redirector->route('settings');
    }
}

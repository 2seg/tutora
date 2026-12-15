<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Exceptions\CalendarConnectionFailed;
use Illuminate\Foundation\Http\FormRequest;

final class GoogleCallbackRequest extends FormRequest implements HasValidationRules
{
    public function rules(): array
    {
        return [];
    }

    public function getAuthorizationCode(): string
    {
        $expectedState = $this->session()->pull('google_oauth_state');

        if ($expectedState === null || !hash_equals($expectedState, $this->string('state')->toString())) {
            throw new CalendarConnectionFailed();
        }

        if ($this->query('error') === 'access_denied') {
            throw new CalendarConnectionFailed('settings.google.errors.access_denied');
        }

        if ($this->string('code')->isEmpty()) {
            throw new CalendarConnectionFailed();
        }

        return $this->string('code')->toString();
    }
}

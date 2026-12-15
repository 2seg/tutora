<?php

declare(strict_types=1);

namespace App\Http\Requests;

interface HasValidationRules
{
    /** @return array<string, list<mixed>> */
    public function rules(): array;
}

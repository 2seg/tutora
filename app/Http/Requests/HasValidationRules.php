<?php

declare(strict_types=1);

namespace App\Http\Requests;

interface HasValidationRules
{
    public function rules(): array;
}

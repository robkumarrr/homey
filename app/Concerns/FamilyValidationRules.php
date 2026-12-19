<?php

namespace App\Concerns;

use App\Models\Family;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait FamilyValidationRules
{
    /**
     * Get the validation rules used to validate family details.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function familyRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'string', Rule::in(Family::timezones())],
        ];
    }
}

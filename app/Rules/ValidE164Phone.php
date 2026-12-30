<?php

namespace App\Rules;

use App\Support\CountryCodes;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates that a normalized phone string conforms to ITU-T E.164 format (+[1-9]\d{6,14}).
 */
class ValidE164Phone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! CountryCodes::isValidE164($value)) {
            $fail('Format nomor HP tidak valid. Periksa kode negara dan nomor telepon Anda.');
        }
    }
}

<?php

namespace App\Rules\Api;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Telemóvel português (últimos 9 dígitos: 91/92/93/96...). Mensagem em inglês para a API. */
class PortugueseMobileNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $value);
        if (strlen($digits) > 9) {
            $digits = substr($digits, -9);
        }
        if (! preg_match('/^9[1236][0-9]{7}$/', $digits)) {
            $fail('The :attribute field must be a valid Portuguese mobile number (e.g. 912 345 678).');
        }
    }
}

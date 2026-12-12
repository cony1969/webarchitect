<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PasswordValue implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Heslo musí byť text.');
        } elseif (str_contains($value, "\0")) {
            $fail('Heslo obsahuje nepovolený znak.');
        } elseif (config('hashing.driver', 'bcrypt') === 'bcrypt' && strlen($value) > 72) {
            $fail('Heslo môže mať najviac 72 bajtov. Znaky s diakritikou môžu zaberať viac bajtov.');
        }
    }
}

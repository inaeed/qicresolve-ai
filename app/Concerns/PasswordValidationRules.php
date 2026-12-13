<?php

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        return [
            'required', 'string', 'max:128', Password::default(), 'confirmed',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && str_contains($value, "\0")) {
                    $fail('Password mengandung karakter yang tidak dapat digunakan.');
                }

                if (config('hashing.driver') === 'bcrypt' && is_string($value) && strlen($value) > 72) {
                    $fail('Untuk penyimpanan bcrypt, password maksimal 72 byte.');
                }
            },
        ];
    }

    /**
     * Get the validation rules used to validate the current password.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function currentPasswordRules(): array
    {
        return ['required', 'string', 'current_password'];
    }
}

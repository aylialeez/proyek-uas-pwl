<?php

namespace App\Actions\Fortify;

use Illuminate\Contracts\Validation\Rule;

trait PasswordValidationRules
{
    /**
     * Aturan validasi password: wajib diisi dan harus tepat 6 karakter (min:6 dan max:6).
     *
     * @return array<int, Rule|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        return ['required', 'string', 'min:6', 'max:6', 'confirmed'];
    }
}

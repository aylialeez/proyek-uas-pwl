<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            // No. HP hanya boleh berisi angka (0-9) dengan panjang maksimal 15 digit
            'no_hp' => ['nullable', 'digits_between:1,15'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'wilayah' => ['nullable', Rule::in(['Kota Blitar', 'Kabupaten Blitar'])],
            // Password registrasi pelanggan wajib tepat 6 karakter melalui PasswordValidationRules
            'password' => $this->passwordRules(),
        ], [
            'name.required'         => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email ini sudah terdaftar. Silakan gunakan email lain atau langsung Login.',
            'no_hp.digits_between'  => 'Nomor HP hanya boleh berisi angka (0-9) dengan panjang maksimal 15 digit.',
            'password.required'     => 'Password wajib diisi.',
            'password.min'          => 'Password harus tepat 6 karakter.',
            'password.max'          => 'Password harus tepat 6 karakter.',
            'password.confirmed'    => 'Konfirmasi password tidak cocok.',
        ])->validate();

        // Simpan pelanggan baru secara real-time ke tabel users dengan role default 'pelanggan'.
        // Setelah tersimpan, Fortify langsung melakukan login otomatis untuk user ini sehingga
        // pelanggan bisa langsung berbelanja dan melakukan pemesanan berulang tanpa bentrok dengan data dummy.
        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'no_hp' => $input['no_hp'] ?? null,
            'alamat' => $input['alamat'] ?? null,
            'wilayah' => $input['wilayah'] ?? null,
            'role' => 'pelanggan',
            'password' => Hash::make($input['password']),
        ]);
    }
}

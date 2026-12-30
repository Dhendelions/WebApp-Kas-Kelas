<?php

namespace App\Http\Requests\Auth;

use App\Rules\ValidE164Phone;
use App\Support\CountryCodes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $country = CountryCodes::resolve(
            $this->input('country_iso'),
            $this->input('country_code')
        );

        $normalized = CountryCodes::toE164(
            $country['dial_code'],
            (string) $this->input('phone', '')
        );

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'country_iso' => $country['code'],
            'country_code' => $country['dial_code'],
            'phone_e164' => $normalized,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'country_iso' => ['required', 'string', 'size:2'],
            'country_code' => ['required', 'string', 'max:8'],
            'phone' => ['required', 'string', 'max:30'],
            'phone_e164' => ['required', 'string', new ValidE164Phone(), Rule::unique('users', 'phone_e164')],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        if (app()->getLocale() === 'en') {
            return [
                'name.required' => 'Full name is required.',
                'name.min' => 'Full name must be at least 2 characters.',
                'email.required' => 'Email is required.',
                'email.email' => 'Invalid email format.',
                'email.unique' => 'This email is already registered. Please use another email or log in.',
                'phone.required' => 'Phone number is required.',
                'phone_e164.required' => 'Phone number is required.',
                'phone_e164.unique' => 'This phone number is already registered. Please log in to your account.',
                'password.required' => 'Password is required.',
                'password.confirmed' => 'Password confirmation does not match.',
                'password.min' => 'Password must be at least 8 characters.',
            ];
        }

        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan gunakan email lain atau masuk.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone_e164.required' => 'Nomor HP wajib diisi.',
            'phone_e164.unique' => 'Nomor HP ini sudah terdaftar. Silakan masuk menggunakan akun Anda.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ];
    }
}

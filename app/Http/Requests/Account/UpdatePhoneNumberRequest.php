<?php

namespace App\Http\Requests\Account;

use App\Rules\ValidE164Phone;
use App\Support\CountryCodes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePhoneNumberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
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
        $userId = $this->user()?->id;

        return [
            'current_password' => ['required', 'string', 'current_password'],
            'country_iso' => ['required', 'string', 'size:2'],
            'country_code' => ['required', 'string', 'max:8'],
            'phone' => ['required', 'string', 'max:30'],
            'phone_e164' => [
                'required',
                'string',
                new ValidE164Phone(),
                Rule::unique('users', 'phone_e164')->ignore($userId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Password saat ini wajib diisi untuk mengubah nomor HP.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'phone.required' => 'Nomor HP baru wajib diisi.',
            'phone_e164.required' => 'Nomor HP baru wajib diisi.',
            'phone_e164.unique' => 'Nomor HP ini sudah digunakan oleh akun lain.',
        ];
    }
}

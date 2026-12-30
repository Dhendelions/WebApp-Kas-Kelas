<?php

namespace App\Http\Requests\Auth;

use App\Rules\ValidE164Phone;
use App\Support\CountryCodes;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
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
            'country_iso' => ['required', 'string', 'size:2'],
            'country_code' => ['required', 'string', 'max:8'],
            'phone' => ['required', 'string', 'max:30'],
            'phone_e164' => ['required', 'string', new ValidE164Phone()],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        if (app()->getLocale() === 'en') {
            return [
                'phone.required' => 'Phone number is required.',
                'phone_e164.required' => 'Phone number is required.',
                'password.required' => 'Password is required.',
            ];
        }

        return [
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone_e164.required' => 'Nomor HP wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    /**
     * Attempt to authenticate the user using normalized E.164 phone and password.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'phone_e164' => $this->validated('phone_e164'),
            'password' => $this->validated('password'),
        ];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 60);
            RateLimiter::hit($this->ipThrottleKey(), 60);

            throw ValidationException::withMessages([
                'phone' => app()->getLocale() === 'en'
                    ? 'Invalid phone number or password.'
                    : 'Nomor HP atau password tidak valid.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $phoneLimited = RateLimiter::tooManyAttempts($this->throttleKey(), 5);
        $ipLimited = RateLimiter::tooManyAttempts($this->ipThrottleKey(), 20);

        if (! $phoneLimited && ! $ipLimited) {
            return;
        }

        event(new Lockout($this));

        $seconds = max(
            $phoneLimited ? RateLimiter::availableIn($this->throttleKey()) : 0,
            $ipLimited ? RateLimiter::availableIn($this->ipThrottleKey()) : 0
        );

        throw ValidationException::withMessages([
            'phone' => app()->getLocale() === 'en'
                ? "Too many login attempts. Please try again in {$seconds} seconds."
                : "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower((string) $this->input('phone_e164')) . '|' . $this->ip());
    }

    public function ipThrottleKey(): string
    {
        return 'login-ip|' . $this->ip();
    }
}

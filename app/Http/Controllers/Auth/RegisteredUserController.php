<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\UserActivityLogger;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.auth', [
            'initialMode' => 'register',
        ]);
    }

    public function store(RegisterRequest $request, UserActivityLogger $logger): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $user = DB::transaction(function () use ($validated): User {
                return User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'country_iso' => $validated['country_iso'],
                    'country_dial_code' => $validated['country_code'],
                    'phone_e164' => $validated['phone_e164'],
                    'password' => $validated['password'],
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            $message = str_contains($exception->getMessage(), 'email')
                ? 'Email ini sudah terdaftar. Silakan gunakan email lain atau masuk.'
                : 'Nomor HP ini sudah terdaftar. Silakan masuk menggunakan akun Anda.';

            $field = str_contains($exception->getMessage(), 'email') ? 'email' : 'phone_e164';

            throw ValidationException::withMessages([
                $field => $message,
            ]);
        }

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        $logger->log($user, 'auth.registered', __('kaskelas.logs.registered'), ['country_iso' => $user->country_iso], $request->ip());

        return redirect()->route('home');
    }
}

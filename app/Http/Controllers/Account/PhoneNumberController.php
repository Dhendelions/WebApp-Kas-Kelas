<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePhoneNumberRequest;
use App\Services\UserActivityLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PhoneNumberController extends Controller
{
    public function edit(): View
    {
        return view('account.phone', [
            'user' => auth()->user(),
        ]);
    }

    public function update(UpdatePhoneNumberRequest $request, UserActivityLogger $logger): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $oldCountry = $user->country_iso;

        try {
            $user->forceFill([
                'country_iso' => $validated['country_iso'],
                'country_dial_code' => $validated['country_code'],
                'phone_e164' => $validated['phone_e164'],
            ])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'phone_e164' => app()->getLocale() === 'en'
                    ? 'This phone number is already used by another account.'
                    : 'Nomor HP ini sudah digunakan oleh akun lain.',
            ]);
        }

        $request->session()->regenerate();

        $logger->log($user, 'account.phone_updated', __('kaskelas.logs.phone_updated'), [
            'before_country' => $oldCountry,
            'after_country' => $user->country_iso,
        ], $request->ip());

        return redirect()
            ->route('account.phone.edit')
            ->with('status', __('kaskelas.flash.phone_updated', ['phone' => $user->phone_e164]));
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        Password::sendResetLink(['email' => strtolower(trim($validated['email']))]);

        // Always return a generic status message so email registration cannot be enumerated.
        return back()->with(
            'status',
            'Jika email terdaftar pada KasKelas, tautan reset password yang berlaku sementara telah dikirim ke email Anda.'
        );
    }
}

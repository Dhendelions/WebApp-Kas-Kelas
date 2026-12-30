<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\UserActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.auth', [
            'initialMode' => 'login',
        ]);
    }

    public function store(LoginRequest $request, UserActivityLogger $logger): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        if ($user = $request->user()) {
            $logger->log($user, 'auth.login', __('kaskelas.logs.login'), ['method' => 'phone_password'], $request->ip());
        }

        return redirect()->intended(route('home', absolute: false));
    }

    public function destroy(Request $request, UserActivityLogger $logger): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        if ($user) {
            try {
                $logger->log($user, 'auth.logout', __('kaskelas.logs.logout'), [], $request->ip());
            } catch (\Throwable $e) {
                report($e);
            }
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            $request->session()->flash('status', __('kaskelas.flash.logged_out'));

            return response()->json([
                'ok' => true,
                'redirect' => route('login'),
            ]);
        }

        return redirect()->route('login')->with('status', __('kaskelas.flash.logged_out'));
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Persists user theme preference ('dark', 'light', or 'system') in database (when signed in), session, and cookie.
 */
class ThemePreferenceController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'theme' => ['required', 'string', 'in:dark,light,system'],
        ]);

        $theme = $validated['theme'];
        $request->session()->put('kaskelas_theme', $theme);

        if ($user = $request->user()) {
            $user->forceFill(['theme_preference' => $theme])->save();
        }

        return response()
            ->json(['theme' => $theme])
            ->cookie('kaskelas_theme', $theme, 60 * 24 * 365, '/', null, false, false, false, 'Lax');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\UserActivityLog;
use App\Services\UserActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $activeSessionsCount = 1;
        if (config('session.driver') === 'database') {
            $activeSessionsCount = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->count();
        }

        $logCategory = (string) $request->query('log_type', 'all');
        $accountLogs = UserActivityLog::query()
            ->where('user_id', $user->id)
            ->when($logCategory === 'auth', fn ($q) => $q->where('action', 'like', 'auth.%'))
            ->when($logCategory === 'settings', fn ($q) => $q->where('action', 'like', 'settings.%'))
            ->when($logCategory === 'profile', fn ($q) => $q->where(function ($sub) {
                $sub->where('action', 'like', 'profile.%')->orWhere('action', 'like', 'account.%');
            }))
            ->latest('created_at')
            ->latest('id')
            ->limit(15)
            ->get();

        return view('settings.index', [
            'user' => $user,
            'notifications' => $user->notificationSettings(),
            'privacy' => $user->privacySettings(),
            'accessibility' => $user->accessibilitySettings(),
            'activeSessionsCount' => max(1, $activeSessionsCount),
            'accountLogs' => $accountLogs,
            'accountLogFilter' => $logCategory,
        ]);
    }

    public function updatePassword(Request $request, UserActivityLogger $logger): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $validated['password']])->save();

        $logger->log(
            $user,
            'settings.password_updated',
            __('kaskelas.logs.settings_password'),
            [],
            $request->ip()
        );

        return back()->with('status', __('kaskelas.flash.password_saved'));
    }

    public function updatePreferences(Request $request, UserActivityLogger $logger): RedirectResponse
    {
        $user = $request->user();
        $section = (string) $request->input('section', 'all');

        if ($section === 'language') {
            $validated = $request->validate([
                'locale' => ['required', 'in:id,en'],
            ]);
            $oldLocale = $user->locale ?? 'id';
            $user->forceFill(['locale' => $validated['locale']])->save();
            $request->session()->put('kaskelas_locale', $validated['locale']);

            $logger->log($user, 'settings.language_updated', __('kaskelas.logs.settings_language'), [
                'before_locale' => $oldLocale,
                'after_locale' => $validated['locale'],
            ], $request->ip());

            return back()->with('status', __('kaskelas.flash.language_saved'));
        }

        if ($section === 'notifications') {
            $oldPrefs = $user->notificationSettings();
            $newPrefs = [
                'group_messages' => $request->boolean('group_messages'),
                'invitations' => $request->boolean('invitations'),
                'transaction_updates' => $request->boolean('transaction_updates'),
                'community_updates' => $request->boolean('community_updates'),
            ];
            $user->forceFill(['notification_preferences' => $newPrefs])->save();

            $logger->log($user, 'settings.notifications_updated', __('kaskelas.logs.settings_notifications'), [
                'before' => $oldPrefs,
                'after' => $user->notificationSettings(),
            ], $request->ip());

            return back()->with('status', __('kaskelas.flash.notifications_saved'));
        }

        if ($section === 'privacy') {
            $oldPriv = $user->privacySettings();
            $newPriv = [
                'show_phone_to_group' => $request->boolean('show_phone_to_group'),
                'show_read_receipts' => $request->boolean('show_read_receipts'),
            ];
            $user->forceFill(['privacy_preferences' => $newPriv])->save();

            $logger->log($user, 'settings.privacy_updated', __('kaskelas.logs.settings_privacy'), [
                'before' => $oldPriv,
                'after' => $newPriv,
            ], $request->ip());

            return back()->with('status', __('kaskelas.flash.privacy_saved'));
        }

        if ($section === 'accessibility') {
            $validated = $request->validate([
                'text_scale' => ['required', 'in:small,normal,large'],
            ]);

            $oldA11y = $user->accessibilitySettings();
            $newA11y = [
                'text_scale' => $validated['text_scale'],
                'high_contrast' => $request->boolean('high_contrast'),
                'reduce_motion' => $request->boolean('reduce_motion'),
            ];
            $user->forceFill(['accessibility_preferences' => $newA11y])->save();

            $logger->log($user, 'settings.accessibility_updated', __('kaskelas.logs.settings_accessibility'), [
                'before' => $oldA11y,
                'after' => $newA11y,
            ], $request->ip());

            return back()->with('status', __('kaskelas.flash.accessibility_saved'));
        }

        return back();
    }
}

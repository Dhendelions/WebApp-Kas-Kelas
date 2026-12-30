<?php

use App\Http\Controllers\Account\PhoneNumberController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\GroupExportController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ThemePreferenceController;
use Illuminate\Http\Middleware\SetCacheHeaders;
use App\Livewire\DesignFoundationShowcase;
use App\Livewire\GroupActivity;
use App\Livewire\GroupChat;
use App\Livewire\GroupClassCash;
use App\Livewire\GroupCommunity;
use App\Livewire\GroupFinance;
use App\Livewire\GroupHome;
use App\Livewire\GroupInformation;
use App\Livewire\GroupMembers;
use App\Livewire\GroupOverview;
use App\Livewire\GroupTransactions;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $user = auth()->user();
    if ($user->last_visited_chat_group_id) {
        $lastGroup = \App\Models\Group::find($user->last_visited_chat_group_id);
        if ($lastGroup && $lastGroup->isActiveMember($user)) {
            return redirect()->route('groups.chat', ['group' => $lastGroup->id]);
        }
    }

    return redirect()->route('home');
})->name('root');

Route::get('/design-system', DesignFoundationShowcase::class)
    ->name('design-foundation');

Route::post('/preferences/theme', [ThemePreferenceController::class, 'update'])
    ->name('preferences.theme.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::middleware(SetCacheHeaders::using('private;no_store;no_cache;must_revalidate'))->group(function () {
    // Prompt 4: Group Home, Create/Join Group, Notifications
    Route::get('/home', GroupHome::class)->name('home');
    Route::get('/invite/{code}', function (string $code) {
        return redirect()->route('home', ['invite' => $code]);
    })->name('invite.show');

    Route::get('/notifications', [NotificationsController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationsController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationsController::class, 'markAllRead'])->name('notifications.read-all');

    // Prompt 5: Settings & Separate Edit Profile
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/preferences', [SettingsController::class, 'updatePreferences'])->name('settings.preferences.update');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/account/phone', [PhoneNumberController::class, 'edit'])->name('account.phone.edit');
    Route::put('/account/phone', [PhoneNumberController::class, 'update'])->name('account.phone.update');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Secure Private Media Serving
    Route::get('/avatars/users/{user}', [MediaController::class, 'avatar'])->name('avatars.show');
    Route::get('/groups/{group}/avatar', [MediaController::class, 'groupAvatar'])->name('groups.avatar');
    Route::get('/groups/{group}/attachments/{attachment}', [MediaController::class, 'attachment'])->name('groups.attachments.show');
    Route::get('/groups/{group}/transactions/{transaction}/receipt', [MediaController::class, 'receipt'])->name('groups.transactions.receipt');

    // Group Workspace (Simplified Group Overview + 6 Workspace Modules)
    Route::get('/groups/{group}/info', GroupInformation::class)->name('groups.info');
    Route::get('/groups/{group}', function (\App\Models\Group $group) {
        \Illuminate\Support\Facades\Gate::authorize('view', $group);
        return redirect()->route('groups.chat', ['group' => $group->id]);
    })->name('groups.overview');
    Route::get('/groups/{group}/chat', GroupChat::class)->name('groups.chat');
    Route::get('/groups/{group}/finance', GroupFinance::class)->name('groups.finance');
    Route::get('/groups/{group}/class-cash', GroupClassCash::class)->name('groups.class-cash');
    Route::get('/groups/{group}/transactions', GroupTransactions::class)->name('groups.transactions');
    Route::get('/groups/{group}/community', GroupCommunity::class)->name('groups.community');
    Route::get('/groups/{group}/activity', GroupActivity::class)->name('groups.activity');
    Route::get('/groups/{group}/members', GroupMembers::class)->name('groups.members');
    Route::get('/groups/{group}/export', GroupExportController::class)->name('groups.export');
    });
});

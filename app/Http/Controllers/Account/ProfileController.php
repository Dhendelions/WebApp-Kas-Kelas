<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Services\UserActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', [
            'user' => auth()->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request, UserActivityLogger $logger): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $oldName = $user->name;
        $oldEmail = $user->email;

        $avatarPath = $user->avatar_path;

        if ($request->boolean('remove_avatar') && $avatarPath) {
            Storage::disk('local')->delete($avatarPath);
            $avatarPath = null;
        }

        if ($request->hasFile('avatar')) {
            if ($avatarPath) {
                Storage::disk('local')->delete($avatarPath);
            }
            $avatarPath = $request->file('avatar')->store('avatars/' . $user->id, 'local');
        }

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'avatar_path' => $avatarPath,
        ])->save();

        $logger->log($user, 'profile.updated', __('kaskelas.logs.profile_updated'), [
            'before_name' => $oldName,
            'after_name' => $user->name,
            'email_changed' => $oldEmail !== $user->email,
            'avatar_updated' => $request->hasFile('avatar') || $request->boolean('remove_avatar'),
        ], $request->ip());

        return redirect()
            ->route('profile.edit')
            ->with('status', __('kaskelas.flash.profile_updated'));
    }
}

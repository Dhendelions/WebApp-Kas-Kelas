<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\GroupMessageAttachment;
use App\Models\GroupTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves private storage media (user avatars and group chat attachments) strictly after authorization.
 */
class MediaController extends Controller
{
    public function groupAvatar(Group $group): StreamedResponse
    {
        Gate::authorize('view', $group);
        abort_unless($group->avatar_path && Storage::disk('local')->exists($group->avatar_path), 404);

        return Storage::disk('local')->response($group->avatar_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function avatar(Request $request, User $user): StreamedResponse
    {
        $viewer = $request->user();
        $sharesGroup = $viewer->id === $user->id || $viewer->groupMemberships()
            ->where('status', 'active')
            ->whereIn('group_id', $user->groupMemberships()->where('status', 'active')->select('group_id'))
            ->exists();

        abort_unless($sharesGroup, 403);
        abort_unless($user->avatar_path && Storage::disk('local')->exists($user->avatar_path), 404);

        return Storage::disk('local')->response($user->avatar_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function attachment(Request $request, Group $group, GroupMessageAttachment $attachment): StreamedResponse
    {
        Gate::authorize('viewAttachment', [$group, $attachment]);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        if ($request->boolean('download') || ! $attachment->is_image) {
            return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function receipt(Request $request, Group $group, GroupTransaction $transaction): StreamedResponse
    {
        Gate::authorize('viewReceipt', [$group, $transaction]);

        abort_unless(
            $transaction->hasReceipt() && Storage::disk($transaction->receipt_disk ?? 'local')->exists($transaction->receipt_path),
            404
        );

        $disk = $transaction->receipt_disk ?? 'local';
        $name = $transaction->receipt_original_name ?: 'bukti-transaksi';

        if ($request->boolean('download') || ! $transaction->isImageReceipt()) {
            return Storage::disk($disk)->download($transaction->receipt_path, $name, [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return Storage::disk($disk)->response($transaction->receipt_path, $name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}

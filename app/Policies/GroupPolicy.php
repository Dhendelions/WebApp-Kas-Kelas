<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\GroupMessage;
use App\Models\GroupMessageAttachment;
use App\Models\GroupTransaction;
use App\Models\User;

class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        return $group->isActiveMember($user);
    }

    public function viewFinanceSummary(User $user, Group $group): bool
    {
        return $group->canViewBalance($user);
    }

    public function manageFinance(User $user, Group $group): bool
    {
        return $group->isAdmin($user);
    }

    public function viewTransaction(User $user, Group $group, GroupTransaction $transaction): bool
    {
        if ($transaction->group_id !== $group->id || ! $group->isActiveMember($user)) {
            return false;
        }

        if ($transaction->visibility === GroupTransaction::VISIBILITY_PUBLIC) {
            return true;
        }

        return $group->isAdmin($user);
    }

    public function viewReceipt(User $user, Group $group, GroupTransaction $transaction): bool
    {
        return $this->viewTransaction($user, $group, $transaction);
    }

    public function exportReport(User $user, Group $group): bool
    {
        return $group->isActiveMember($user);
    }

    public function sendMessage(User $user, Group $group): bool
    {
        return $group->isActiveMember($user);
    }

    public function manageMessage(User $user, Group $group, GroupMessage $message): bool
    {
        return $message->group_id === $group->id
            && $group->isActiveMember($user)
            && (int) $message->user_id === (int) $user->id;
    }

    public function deleteMessage(User $user, Group $group, GroupMessage $message): bool
    {
        return $message->group_id === $group->id
            && $group->isActiveMember($user)
            && ((int) $message->user_id === (int) $user->id || $group->isAdmin($user));
    }

    public function pinMessage(User $user, Group $group): bool
    {
        return $group->isAdmin($user);
    }

    public function manageMembers(User $user, Group $group): bool
    {
        return $group->isAdmin($user);
    }

    public function manageInvitations(User $user, Group $group): bool
    {
        return $group->isAdmin($user);
    }

    public function manageSettings(User $user, Group $group): bool
    {
        return $group->isAdmin($user);
    }

    public function viewAttachment(User $user, Group $group, GroupMessageAttachment $attachment): bool
    {
        return $attachment->group_id === $group->id && $group->isActiveMember($user);
    }

    public function manageBudgets(User $user, Group $group): bool
    {
        return $group->isAdmin($user);
    }

    public function createSuggestion(User $user, Group $group): bool
    {
        return $group->isActiveMember($user);
    }

    public function manageSuggestions(User $user, Group $group): bool
    {
        return $group->isAdmin($user);
    }

    public function votePoll(User $user, Group $group): bool
    {
        return $group->isActiveMember($user);
    }

    public function managePolls(User $user, Group $group): bool
    {
        return $group->isAdmin($user);
    }

    public function viewActivityLog(User $user, Group $group): bool
    {
        return $group->isActiveMember($user);
    }
}

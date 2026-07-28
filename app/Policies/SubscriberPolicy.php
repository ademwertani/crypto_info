<?php

namespace App\Policies;

use App\Models\Subscriber;
use App\Models\User;

/**
 * Subscribers only ever originate from the public double opt-in form —
 * SubscriberResource registers no create/edit pages (see its class
 * comment). This policy documents that on purpose: any authenticated admin
 * panel user may view/delete (same access every admin already had, since
 * User::canAccessPanel() grants full access with no role restriction),
 * none may create or update a subscriber by hand.
 */
class SubscriberPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Subscriber $subscriber): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Subscriber $subscriber): bool
    {
        return false;
    }

    public function delete(User $user, Subscriber $subscriber): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }
}

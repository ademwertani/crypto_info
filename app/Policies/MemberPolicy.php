<?php

namespace App\Policies;

use App\Models\Member;

/**
 * Front-end "Mon compte" is strictly self-service (AccountController::show/
 * destroy always act on $request->user('member'), never on another
 * member's row) — this policy documents and enforces that "self only" rule
 * rather than changing what the account page already does.
 */
class MemberPolicy
{
    public function view(Member $actor, Member $target): bool
    {
        return $actor->is($target);
    }

    public function update(Member $actor, Member $target): bool
    {
        return $actor->is($target);
    }

    public function delete(Member $actor, Member $target): bool
    {
        return $actor->is($target);
    }
}

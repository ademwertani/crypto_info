<?php

namespace App\Actions\Fortify;

use App\Models\Member;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateMemberProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * @param  Member  $user
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update($user, array $input): void
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('members')->ignore($user->id),
            ],
            'locale' => ['required', 'string', Rule::in(Member::LOCALES)],
        ])->validateWithBag('updateProfileInformation');

        if ($input['email'] !== $user->email) {
            $this->updateVerifiedUser($user, $input);
        } else {
            $user->forceFill([
                'name' => $input['name'],
                'locale' => $input['locale'],
            ])->save();
        }
    }

    /**
     * Email changed — require re-verification rather than trusting the new address.
     *
     * @param  array<string, string>  $input
     */
    protected function updateVerifiedUser(Member $user, array $input): void
    {
        $user->forceFill([
            'name' => $input['name'],
            'email' => $input['email'],
            'locale' => $input['locale'],
            'email_verified_at' => null,
        ])->save();

        $user->sendEmailVerificationNotification();
    }
}

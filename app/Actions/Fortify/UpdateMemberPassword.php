<?php

namespace App\Actions\Fortify;

use App\Models\Member;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class UpdateMemberPassword implements UpdatesUserPasswords
{
    use PasswordValidationRules;

    /**
     * @param  Member  $user
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update($user, array $input): void
    {
        Validator::make($input, [
            // Scoped to the 'member' guard — checking against the wrong
            // guard here would silently validate against whichever admin
            // happens to be logged in on 'web' in the same browser.
            'current_password' => ['required', 'string', 'current_password:member'],
            'password' => $this->passwordRules(),
        ], [
            'current_password.current_password' => __('auth.current_password_incorrect'),
        ])->validateWithBag('updatePassword');

        $user->forceFill([
            'password' => Hash::make($input['password']),
        ])->save();
    }
}

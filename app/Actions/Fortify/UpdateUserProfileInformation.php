<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Rules\NotReservedUsername;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, mixed>  $input
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'username' => ['required', 'string', 'min:3', 'max:255', Rule::unique('users')->ignore($user->id), 'alpha_dash', 'not_regex:/^\d+$/', new NotReservedUsername],
            'phone' => ['required', 'regex:/^\+[1-9]\d{7,14}$/', Rule::unique('users')->ignore($user->id)],
            'photo' => ['nullable', 'mimes:jpg,jpeg,png', 'max:1024'],
        ])->validateWithBag('updateProfileInformation');

        if (isset($input['photo'])) {
            $user->updateProfilePhoto($input['photo']);
        }

        if ($input['phone'] !== $user->phone || $input['email'] !== $user->email) {
            // A changed phone or account email invalidates the previous contact confirmation.
            $user->phone_verified_at = null;
            $user->phone_confirmation_method = null;
            DB::table('phone_email_verifications')->where('user_id', $user->id)->delete();
        }

        if ($input['phone'] !== $user->phone) {
            // WhatsApp consent belongs to the exact phone number, never a replacement number.
            $user->whatsapp_opted_in_at = null;
            $user->whatsapp_opt_in_phone = null;
        }

        if (
            $input['email'] !== $user->email &&
            $user instanceof MustVerifyEmail
        ) {
            $this->updateVerifiedUser($user, $input);
        } else {
            $user->forceFill([
                'name' => $input['name'],
                'username' => $input['username'],
                'phone' => $input['phone'],
                'email' => $input['email'],
            ])->save();
        }
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, string>  $input
     */
    protected function updateVerifiedUser(User $user, array $input): void
    {
        $user->forceFill([
            'name' => $input['name'],
            'username' => $input['username'],
            'phone' => $input['phone'],
            'email' => $input['email'],
            'email_verified_at' => null,
        ])->save();

        $user->sendEmailVerificationNotification();
    }
}

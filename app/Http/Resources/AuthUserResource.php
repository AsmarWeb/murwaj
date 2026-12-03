<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'username' => $this->username,
            'email' => $this->email, 'phone' => $this->phone,
            'email_verified' => $this->hasVerifiedEmail(),
            'phone_contact_confirmed' => $this->hasVerifiedPhone(),
            'phone_confirmation_method' => $this->phone_confirmation_method,
            // Backwards-compatible alias; this is not a claim of phone-number ownership.
            'phone_verified' => $this->hasVerifiedPhone(),
            'two_factor_enabled' => $this->hasEnabledTwoFactorAuthentication(),
            'profile_photo_url' => $this->profile_photo_url,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MobilePostCommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'post_id' => (int) $this->post_id,
            'comment' => (string) $this->comment,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => (int) $this->user->id,
                'name' => (string) $this->user->name,
                'profile_photo_url' => $this->user->profile_photo_url,
            ]),
            'is_mine' => (int) $this->user_id === (int) $request->user()->id,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

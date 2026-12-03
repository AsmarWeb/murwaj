<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MobilePostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'caption' => $this->caption,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => (int) $this->user->id,
                'name' => (string) $this->user->name,
                'profile_photo_url' => $this->user->profile_photo_url,
            ]),
            'media' => $this->whenLoaded('media', fn () => $this->media->map(fn ($media) => [
                'id' => (int) $media->id,
                'url' => Storage::disk('public')->url($media->file_path),
                'file_type' => $media->file_type,
            ])->values()),
            'likes_count' => (int) ($this->likes_count ?? 0),
            'comments_count' => (int) ($this->comments_count ?? 0),
            'liked_by_me' => (bool) ($this->liked_by_me ?? false),
            'is_mine' => (int) $this->user_id === (int) $request->user()->id,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}

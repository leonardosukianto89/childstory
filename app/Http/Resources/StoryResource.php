<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'cover_url' => $this->cover_path
                ? Storage::disk($this->cover_disk)->url($this->cover_path)
                : null,
            'version' => $this->version,
            'published_at' => $this->published_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'images' => StoryImageResource::collection($this->whenLoaded('images')),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $coverUrl = $this->cover_url;
        if (! $coverUrl && $this->relationLoaded('firstImage')) {
            $coverUrl = $this->firstImage?->url;
        }
        if (! $coverUrl && $this->relationLoaded('images')) {
            $coverUrl = $this->images->first()?->url;
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'cover_url' => $coverUrl,
            'version' => $this->version,
            'created_at' => $this->created_at?->toISOString(),
            'published_at' => $this->published_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'images' => StoryImageResource::collection($this->whenLoaded('images')),
        ];
    }
}

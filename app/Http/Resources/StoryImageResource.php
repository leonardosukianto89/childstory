<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoryImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'position' => $this->position,
            'size' => $this->size,
            'mime_type' => $this->mime_type,
            'width' => $this->width,
            'height' => $this->height,
            'metadata' => $this->metadata,
        ];
    }
}

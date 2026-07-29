<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class StoryImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => Storage::disk($this->disk)->url($this->path),
            'position' => $this->position,
            'size' => $this->size,
            'mime_type' => $this->mime_type,
            'width' => $this->width,
            'height' => $this->height,
            'metadata' => $this->metadata,
        ];
    }
}

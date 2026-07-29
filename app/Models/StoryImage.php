<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class StoryImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'disk', 'path', 'position', 'size', 'mime_type', 'width', 'height', 'metadata',
    ];

    protected $casts = [
        'position' => 'integer',
        'size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::deleted(fn (StoryImage $image) => Storage::disk($image->disk)->delete($image->path));
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    public function getUrlAttribute(): string
    {
        if ($this->disk === 'public_uploads') {
            return asset($this->path);
        }

        return Storage::disk($this->disk)->url($this->path);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Story extends Model
{
    use HasFactory;

    protected array $orphanedMediaPaths = [];

    protected $fillable = [
        'title', 'slug', 'description', 'cover_disk', 'cover_path', 'is_published',
        'published_at', 'version',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'version' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Story $story): void {
            if (! $story->slug) {
                $base = Str::slug($story->title) ?: Str::lower(Str::random(8));
                $slug = $base;
                $suffix = 2;

                while (static::query()->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$suffix++;
                }

                $story->slug = $slug;
            }
        });

        static::deleting(function (Story $story): void {
            $story->orphanedMediaPaths = $story->images()
                ->get(['disk', 'path'])
                ->map(fn (StoryImage $image) => [$image->disk, $image->path])
                ->all();
        });

        static::deleted(function (Story $story): void {
            foreach ($story->orphanedMediaPaths as [$disk, $path]) {
                Storage::disk($disk)->delete($path);
            }

            if ($story->cover_path) {
                Storage::disk($story->cover_disk)->delete($story->cover_path);
            }
        });
    }

    public function images(): HasMany
    {
        return $this->hasMany(StoryImage::class)->orderBy('position')->orderBy('id');
    }

    public function firstImage(): HasOne
    {
        return $this->hasOne(StoryImage::class)->orderBy('position')->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function getCoverUrlAttribute(): ?string
    {
        if (! $this->cover_path) {
            return null;
        }

        if ($this->cover_disk === 'public_uploads') {
            return asset($this->cover_path);
        }

        return Storage::disk($this->cover_disk)->url($this->cover_path);
    }
}

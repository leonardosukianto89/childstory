<?php

namespace App\Services;

use App\Models\Story;
use App\Models\StoryImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class StoryImageService
{
    public function __construct(
        private readonly string $disk = 'public_uploads',
        private readonly string $directory = 'stories',
    ) {
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function add(Story $story, array $files): Collection
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($story, $files, &$storedPaths): Collection {
                $lockedStory = Story::query()->lockForUpdate()->findOrFail($story->getKey());
                $nextPosition = (int) $lockedStory->images()->max('position') + 1;
                $created = collect();

                foreach ($files as $file) {
                    $mime = $file->getMimeType();
                    $extension = $this->extensionForMime($mime);
                    $path = trim($this->directory, '/').'/'.$story->getKey().'/'.Str::uuid().'.'.$extension;

                    if (! Storage::disk($this->disk)->putFileAs(
                        dirname($path),
                        $file,
                        basename($path)
                    )) {
                        throw new \RuntimeException('Gagal menyimpan gambar cerita.');
                    }

                    $storedPaths[] = $path;
                    $dimensions = @getimagesize($file->getRealPath()) ?: [null, null];

                    $created->push($lockedStory->images()->create([
                        'disk' => $this->disk,
                        'path' => $path,
                        'position' => $nextPosition++,
                        'size' => $file->getSize(),
                        'mime_type' => $mime,
                        'width' => $dimensions[0],
                        'height' => $dimensions[1],
                        'metadata' => [],
                    ]));
                }

                $this->bump($lockedStory);

                return $created;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk($this->disk)->delete($path);
            }

            throw $exception;
        }
    }

    public function remove(StoryImage $image): void
    {
        $disk = $image->disk;
        $path = $image->path;

        DB::transaction(function () use ($image): void {
            $story = Story::query()->lockForUpdate()->findOrFail($image->story_id);
            StoryImage::query()->whereKey($image->getKey())->delete();
            $this->normalize($story);
            $this->bump($story);
        });

        Storage::disk($disk)->delete($path);
    }

    /**
     * @param  array<int, int>  $imageIds
     */
    public function reorder(Story $story, array $imageIds): void
    {
        DB::transaction(function () use ($story, $imageIds): void {
            $lockedStory = Story::query()->lockForUpdate()->findOrFail($story->getKey());
            $existingIds = $lockedStory->images()->pluck('id')->map(fn ($id) => (int) $id)->all();

            if (count($imageIds) !== count(array_unique($imageIds))
                || array_diff($existingIds, $imageIds)
                || array_diff($imageIds, $existingIds)) {
                throw new InvalidArgumentException('Urutan harus memuat setiap gambar cerita tepat satu kali.');
            }

            $offset = count($imageIds) + 1000;
            $lockedStory->images()->increment('position', $offset);

            foreach (array_values($imageIds) as $position => $id) {
                StoryImage::query()
                    ->where('story_id', $lockedStory->getKey())
                    ->whereKey($id)
                    ->update(['position' => $position + 1]);
            }

            $this->bump($lockedStory);
        });
    }

    private function normalize(Story $story): void
    {
        $ids = $story->images()->pluck('id');
        $story->images()->increment('position', $ids->count() + 1000);

        foreach ($ids as $index => $id) {
            StoryImage::query()->whereKey($id)->update(['position' => $index + 1]);
        }
    }

    private function bump(Story $story): void
    {
        $story->increment('version');
        $story->touch();
    }

    private function extensionForMime(?string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => throw new InvalidArgumentException('Tipe gambar tidak didukung.'),
        };
    }
}

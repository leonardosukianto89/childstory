<?php

namespace App\Http\Controllers;

use App\Models\Story;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StoryController extends Controller
{
    private const UPLOAD_DISK = 'public_uploads';

    public function index(): View
    {
        return view('dashboard', [
            'stories' => Story::with('images')->withCount('images')->latest()->paginate(12),
        ]);
    }

    public function create(): View
    {
        return view('stories.form', ['story' => new Story()]);
    }

    public function edit(Story $story): View
    {
        return view('stories.form', ['story' => $story->load('images')]);
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate(['image' => ['required', 'image', 'max:10240']]);
        $token = (string) Str::uuid();
        $path = $request->file('image')->storeAs('story-temp/'.$request->session()->getId(), $token.'.'.$request->file('image')->extension(), self::UPLOAD_DISK);
        $uploads = $request->session()->get('story_uploads', []);
        $uploads[$token] = $path;
        $request->session()->put('story_uploads', $uploads);

        return response()->json(['token' => $token, 'url' => asset($path)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $story = DB::transaction(function () use ($request, $data) {
            $story = Story::create($data);
            $this->syncImages($request, $story, $data['image_order']);
            return $story;
        });

        return redirect()->route('stories.edit', $story)->with('status', 'Cerita berhasil dibuat.');
    }

    public function update(Request $request, Story $story): RedirectResponse
    {
        $data = $this->validated($request);
        $deleteAfterCommit = [];
        DB::transaction(function () use ($request, $story, $data, &$deleteAfterCommit) {
            $story->update($data);
            $kept = collect($data['image_order'])->filter(fn ($item) => str_starts_with($item, 'old:'))->map(fn ($item) => (int) substr($item, 4));
            $deleteAfterCommit = $story->images()->whereNotIn('id', $kept)->get(['disk', 'path'])->all();
            $this->syncImages($request, $story, $data['image_order']);
        });
        foreach ($deleteAfterCommit as $image) {
            Storage::disk($image->disk)->delete($image->path);
        }

        return back()->with('status', 'Cerita berhasil diperbarui.');
    }

    public function destroy(Story $story): RedirectResponse
    {
        $images = $story->images()->get(['disk', 'path'])->all();
        DB::transaction(fn () => $story->delete());
        foreach ($images as $image) {
            Storage::disk($image->disk)->delete($image->path);
        }

        return redirect()->route('dashboard')->with('status', 'Cerita berhasil dihapus.');
    }

    public function publish(Story $story): RedirectResponse
    {
        $publishing = ! $story->is_published;
        $story->update([
            'is_published' => $publishing,
            'published_at' => $publishing ? now() : null,
        ]);
        return back()->with('status', $story->is_published ? 'Cerita dipublikasikan.' : 'Cerita disembunyikan.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image_order' => ['required', 'array', 'min:1'],
            'image_order.*' => ['required', 'string', 'distinct'],
        ]);
    }

    private function syncImages(Request $request, Story $story, array $order): void
    {
        $uploads = $request->session()->get('story_uploads', []);
        $oldIds = collect($order)->filter(fn ($v) => str_starts_with($v, 'old:'))->map(fn ($v) => (int) substr($v, 4));
        if ($oldIds->count() !== $story->images()->whereIn('id', $oldIds)->count()) {
            throw ValidationException::withMessages(['image_order' => 'Salah satu gambar lama bukan milik cerita ini.']);
        }

        foreach ($order as $position => $item) {
            if (str_starts_with($item, 'old:')) {
                $story->images()->whereKey((int) substr($item, 4))->update(['position' => $position + 100000]);
                continue;
            }
            $token = str_starts_with($item, 'new:') ? substr($item, 4) : '';
            $source = $uploads[$token] ?? $this->findTemporaryUpload($token);
            if (! $source) {
                throw ValidationException::withMessages(['image_order' => 'Upload baru tidak valid atau bukan milik sesi ini.']);
            }
            $target = 'stories/'.$story->id.'/'.basename($source);
            Storage::disk(self::UPLOAD_DISK)->move($source, $target);
            $story->images()->create([
                'disk' => self::UPLOAD_DISK,
                'path' => $target,
                'position' => $position + 100000,
            ]);
            unset($uploads[$token]);
        }
        foreach ($order as $position => $item) {
            if (str_starts_with($item, 'old:')) {
                $story->images()->whereKey((int) substr($item, 4))->update(['position' => $position]);
            } else {
                $story->images()->where('path', 'like', '%/'.substr($item, 4).'.%')->update(['position' => $position]);
            }
        }
        $story->images()->where('position', '>=', 100000)->delete();
        $request->session()->put('story_uploads', $uploads);
    }

    private function findTemporaryUpload(string $token): ?string
    {
        if (! Str::isUuid($token)) {
            return null;
        }

        foreach (Storage::disk(self::UPLOAD_DISK)->allFiles('story-temp') as $path) {
            if (pathinfo($path, PATHINFO_FILENAME) === $token) {
                return $path;
            }
        }

        return null;
    }
}

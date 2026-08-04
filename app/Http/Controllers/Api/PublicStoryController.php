<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoryResource;
use App\Models\Story;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicStoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 50);
        $search = trim((string) $request->query('search', ''));
        $sort = (string) $request->query('sort', 'newest');

        $stories = Story::published()
            ->with('firstImage')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            });

        match ($sort) {
            'oldest' => $stories->orderBy('published_at')->orderBy('id'),
            'title_asc' => $stories->orderBy('title')->orderBy('id'),
            'title_desc' => $stories->orderByDesc('title')->orderByDesc('id'),
            default => $stories->orderByDesc('published_at')->orderByDesc('id'),
        };

        return StoryResource::collection(
            $stories->paginate($perPage)
        );
    }

    public function count(): JsonResponse
    {
        return response()->json([
            'data' => [
                'total' => Story::published()->count(),
            ],
        ]);
    }

    public function show(string $story): StoryResource
    {
        $model = Story::published()
            ->when(
                ctype_digit($story),
                fn ($query) => $query->whereKey((int) $story),
                fn ($query) => $query->where('slug', $story),
            )
            ->with('images')
            ->firstOrFail();

        return new StoryResource($model);
    }
}

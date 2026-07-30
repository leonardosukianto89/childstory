<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoryResource;
use App\Models\Story;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicStoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 50);

        return StoryResource::collection(
            Story::published()
                ->with('firstImage')
                ->latest('published_at')
                ->paginate($perPage)
        );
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

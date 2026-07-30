<?php

namespace App\Http\Controllers;

use App\Models\Story;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicStoryPageController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $sort = (string) $request->query('sort', 'newest');

        $stories = Story::published()
            ->with('firstImage')
            ->withCount('images')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(
                $sort === 'title_asc',
                fn ($query) => $query->orderBy('title'),
                fn ($query) => $query->when(
                    $sort === 'title_desc',
                    fn ($query) => $query->orderByDesc('title'),
                    fn ($query) => $query->when(
                        $sort === 'oldest',
                        fn ($query) => $query->oldest('published_at'),
                        fn ($query) => $query->latest('published_at'),
                    ),
                ),
            )
            ->paginate(10)
            ->withQueryString();

        return view('stories.public.index', [
            'stories' => $stories,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function show(string $story): View
    {
        $model = Story::published()
            ->when(
                ctype_digit($story),
                fn ($query) => $query->whereKey((int) $story),
                fn ($query) => $query->where('slug', $story),
            )
            ->with('images')
            ->firstOrFail();

        return view('stories.public.show', ['story' => $model]);
    }
}

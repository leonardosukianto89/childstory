<?php

namespace Tests\Feature;

use App\Models\Story;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicStoryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_story_list_supports_search_and_links_to_reader(): void
    {
        $story = Story::query()->create([
            'title' => 'Kancil Bijak',
            'slug' => 'kancil-bijak',
            'is_published' => true,
            'published_at' => now(),
        ]);
        $story->images()->create([
            'disk' => 'public_uploads',
            'path' => 'stories/1/page-one.jpg',
            'position' => 1,
        ]);
        Story::query()->create([
            'title' => 'Cerita Tersembunyi',
            'slug' => 'cerita-tersembunyi',
            'is_published' => false,
        ]);

        $this->get(route('public.stories.index', ['search' => 'kancil', 'sort' => 'title_asc']))
            ->assertOk()
            ->assertSee('Kancil Bijak')
            ->assertDontSee('Cerita Tersembunyi')
            ->assertSee(route('public.stories.show', 'kancil-bijak'), false);
    }

    public function test_public_story_reader_shows_swipe_pages(): void
    {
        $story = Story::query()->create([
            'title' => 'Reader Story',
            'slug' => 'reader-story',
            'is_published' => true,
            'published_at' => now(),
        ]);
        $story->images()->create([
            'disk' => 'public_uploads',
            'path' => 'stories/1/page-one.jpg',
            'position' => 1,
        ]);

        $this->get(route('public.stories.show', 'reader-story'))
            ->assertOk()
            ->assertSee('Gunakan Prev/Next')
            ->assertSee('id="prevPage"', false)
            ->assertSee('id="nextPage"', false)
            ->assertSee('stories/1/page-one.jpg');
    }

    public function test_legacy_public_story_list_route_still_works_when_document_root_is_public(): void
    {
        Story::query()->create([
            'title' => 'Legacy Story',
            'slug' => 'legacy-story',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->get('/stories')
            ->assertOk()
            ->assertSee('Legacy Story');
    }

    public function test_login_page_uses_child_story_layout(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Login Admin')
            ->assertSee('Masuk Dashboard')
            ->assertSee('Lihat cerita publik');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Story;
use App\Models\StoryImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicStoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_count_only_contains_published_stories(): void
    {
        $this->createPublishedStories(27);
        Story::query()->create([
            'title' => 'Draft',
            'slug' => 'draft',
            'is_published' => false,
        ]);

        $this->getJson('/api/stories/count')
            ->assertOk()
            ->assertExactJson(['data' => ['total' => 27]]);
    }

    public function test_list_supports_pagination_search_and_sorting(): void
    {
        $this->createPublishedStories(27);

        $this->getJson('/api/stories?per_page=10&page=3&sort=oldest')
            ->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.0.title', 'Story 21')
            ->assertJsonPath('meta.current_page', 3)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.total', 27);

        $this->getJson('/api/stories?search=Story%202&sort=title_asc')
            ->assertOk()
            ->assertJsonCount(8, 'data')
            ->assertJsonPath('data.0.title', 'Story 20')
            ->assertJsonPath('meta.total', 8);

        $this->getJson('/api/stories?sort=newest')
            ->assertJsonPath('data.0.title', 'Story 27');
        $this->getJson('/api/stories?sort=oldest')
            ->assertJsonPath('data.0.title', 'Story 01');
        $this->getJson('/api/stories?sort=title_asc')
            ->assertJsonPath('data.0.title', 'Story 01');
        $this->getJson('/api/stories?sort=title_desc')
            ->assertJsonPath('data.0.title', 'Story 27');
    }

    public function test_list_only_contains_published_stories_and_is_bounded(): void
    {
        Story::query()->create([
            'title' => 'Published',
            'slug' => 'published',
            'is_published' => true,
            'published_at' => now(),
        ]);
        Story::query()->create([
            'title' => 'Draft',
            'slug' => 'draft',
            'is_published' => false,
        ]);

        $this->getJson('/api/stories?per_page=999')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'published')
            ->assertJsonPath('meta.per_page', 50);
    }

    public function test_list_uses_first_story_image_as_cover_when_cover_is_missing(): void
    {
        $story = Story::query()->create([
            'title' => 'With Image',
            'slug' => 'with-image',
            'is_published' => true,
            'published_at' => now(),
        ]);

        foreach ([2 => 'second.jpg', 1 => 'first.jpg'] as $position => $path) {
            $story->images()->create([
                'disk' => 'public_uploads',
                'path' => $path,
                'position' => $position,
            ]);
        }

        $this->getJson('/api/stories')
            ->assertOk()
            ->assertJsonPath('data.0.cover_url', asset('first.jpg'))
            ->assertJsonMissingPath('data.0.images');
    }

    public function test_detail_returns_ordered_images_and_media_urls(): void
    {
        Storage::fake('public');
        $story = Story::query()->create([
            'title' => 'A Story',
            'slug' => 'a-story',
            'cover_disk' => 'public_uploads',
            'cover_path' => 'covers/a.jpg',
            'is_published' => true,
            'published_at' => now(),
        ]);

        foreach ([2 => 'second.jpg', 1 => 'first.jpg'] as $position => $path) {
            $story->images()->create([
                'disk' => 'public_uploads',
                'path' => $path,
                'position' => $position,
                'size' => 10,
                'mime_type' => 'image/jpeg',
            ]);
        }

        $this->getJson('/api/stories/a-story')
            ->assertOk()
            ->assertJsonPath('data.images.0.position', 1)
            ->assertJsonPath('data.images.1.position', 2)
            ->assertJsonPath('data.cover_url', asset('covers/a.jpg'))
            ->assertJsonPath('data.images.0.url', asset('first.jpg'));

        $this->getJson("/api/stories/{$story->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $story->id)
            ->assertJsonPath('data.images.0.url', asset('first.jpg'));
    }

    public function test_draft_detail_is_not_found(): void
    {
        Story::query()->create(['title' => 'Draft', 'slug' => 'draft']);

        $this->getJson('/api/stories/draft')->assertNotFound();
    }

    private function createPublishedStories(int $count): void
    {
        for ($index = 1; $index <= $count; $index++) {
            Story::query()->create([
                'title' => sprintf('Story %02d', $index),
                'slug' => "story-{$index}",
                'description' => "Description {$index}",
                'is_published' => true,
                'published_at' => now()->subDays($count - $index),
            ]);
        }
    }
}

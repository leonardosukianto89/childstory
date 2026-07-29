<?php

namespace Tests\Feature;

use App\Http\Requests\StoreStoryImagesRequest;
use App\Models\Story;
use App\Services\StoryImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class StoryImageServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::post('/_test/story-images', function (StoreStoryImagesRequest $request) {
            return response()->noContent();
        });
    }

    public function test_upload_validation_rejects_wrong_type_size_and_count(): void
    {
        $this->postJson('/_test/story-images', [
            'images' => [UploadedFile::fake()->create('fake.jpg', 1, 'text/plain')],
        ])->assertUnprocessable()->assertJsonValidationErrors('images.0');

        $this->postJson('/_test/story-images', [
            'images' => [UploadedFile::fake()->image('large.jpg')->size(10241)],
        ])->assertUnprocessable()->assertJsonValidationErrors('images.0');

        $this->postJson('/_test/story-images', [
            'images' => array_fill(0, 21, UploadedFile::fake()->image('x.jpg')),
        ])->assertUnprocessable()->assertJsonValidationErrors('images');
    }

    public function test_add_reorder_remove_normalizes_positions_and_bumps_version(): void
    {
        Storage::fake('public_uploads');
        $story = Story::query()->create(['title' => 'Story', 'slug' => 'story']);
        $service = new StoryImageService;
        $images = $service->add($story, [
            UploadedFile::fake()->image('one.jpg'),
            UploadedFile::fake()->image('two.png'),
        ]);

        $service->reorder($story, [$images[1]->id, $images[0]->id]);
        $this->assertSame([$images[1]->id, $images[0]->id], $story->images()->pluck('id')->all());

        $service->remove($images[1]);
        $this->assertSame([1], $story->images()->pluck('position')->all());
        $this->assertSame(4, $story->fresh()->version);
        Storage::disk('public_uploads')->assertMissing($images[1]->path);
    }

    public function test_failed_database_transaction_removes_stored_file(): void
    {
        Storage::fake('public_uploads');
        $story = Story::query()->create(['title' => 'Story', 'slug' => 'story']);
        $service = new StoryImageService;

        try {
            $service->add($story, [
                UploadedFile::fake()->image('valid.jpg'),
                UploadedFile::fake()->image('unsupported.bmp'),
            ]);
            $this->fail('Expected upload failure.');
        } catch (\Throwable) {
            $this->assertDatabaseCount('story_images', 0);
            $this->assertSame([], Storage::disk('public_uploads')->allFiles());
        }
    }
}

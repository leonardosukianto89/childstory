<?php

namespace Tests\Feature;

use App\Models\Story;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminStoryDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_and_non_admin_is_forbidden(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get('/dashboard')->assertForbidden();
    }

    public function test_admin_can_create_update_publish_and_delete_story_with_mass_upload_order(): void
    {
        Storage::fake('public_uploads');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $first = $this->post(route('stories.upload'), ['image' => UploadedFile::fake()->image('one.jpg')])
            ->assertOk()->json('token');
        $second = $this->post(route('stories.upload'), ['image' => UploadedFile::fake()->image('two.jpg')])
            ->assertOk()->json('token');

        $this->post(route('stories.store'), [
            'title' => 'Cerita Baru',
            'description' => 'Deskripsi',
            'image_order' => ["new:$second", "new:$first"],
        ])->assertRedirect();

        $story = Story::with('images')->firstOrFail();
        $this->assertCount(2, $story->images);
        $this->assertSame(['public_uploads', 'public_uploads'], $story->images->pluck('disk')->all());
        $this->assertStringContainsString($second, $story->images[0]->path);
        $this->assertStringContainsString($first, $story->images[1]->path);

        $third = $this->post(route('stories.upload'), ['image' => UploadedFile::fake()->image('three.png')])
            ->assertOk()->json('token');
        $this->put(route('stories.update', $story), [
            'title' => 'Cerita Diedit',
            'image_order' => ["old:{$story->images[1]->id}", "new:$third", "old:{$story->images[0]->id}"],
        ])->assertRedirect();

        $this->assertSame(
            [$story->images[1]->id, $story->images[0]->id],
            $story->fresh()->images->filter(fn ($image) => ! str_contains($image->path, $third))->pluck('id')->values()->all()
        );
        $this->patch(route('stories.publish', $story))->assertRedirect();
        $this->assertTrue($story->fresh()->is_published);
        $this->delete(route('stories.destroy', $story))->assertRedirect(route('dashboard'));
        $this->assertDatabaseMissing('stories', ['id' => $story->id]);
    }

    public function test_image_from_another_story_is_rejected(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $one = Story::create(['title' => 'One']);
        $two = Story::create(['title' => 'Two']);
        $foreign = $two->images()->create(['path' => 'stories/2/x.jpg', 'position' => 0]);

        $this->actingAs($admin)->put(route('stories.update', $one), [
            'title' => 'One',
            'image_order' => ["old:$foreign->id"],
        ])->assertSessionHasErrors('image_order');
    }

    public function test_new_upload_can_be_saved_when_session_upload_map_is_missing(): void
    {
        Storage::fake('public_uploads');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $token = $this->post(route('stories.upload'), [
            'image' => UploadedFile::fake()->image('page.jpg'),
        ])->assertOk()->json('token');

        $this->withSession(['story_uploads' => []])
            ->post(route('stories.store'), [
                'title' => 'Fallback Upload',
                'image_order' => ["new:$token"],
            ])->assertRedirect();

        $story = Story::with('images')->firstOrFail();
        $this->assertSame('Fallback Upload', $story->title);
        $this->assertSame('public_uploads', $story->images->first()->disk);
        $this->assertStringStartsWith('stories/'.$story->id.'/', $story->images->first()->path);
    }

    public function test_form_uses_relative_upload_url(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('stories.create'))
            ->assertOk()
            ->assertSee('action="/dashboard/stories"', false)
            ->assertSee('const uploadUrl="\/dashboard\/uploads"', false)
            ->assertDontSee('action="http://localhost/dashboard/stories"', false);
    }

    public function test_edit_form_shows_existing_story_image_preview(): void
    {
        Storage::fake('public_uploads');
        $admin = User::factory()->create(['is_admin' => true]);
        $story = Story::create(['title' => 'Preview Story']);
        $image = $story->images()->create([
            'disk' => 'public_uploads',
            'path' => 'stories/1/page.jpg',
            'position' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('stories.edit', $story))
            ->assertOk()
            ->assertSee($image->url, false)
            ->assertSee('Halaman tersimpan');
    }
}

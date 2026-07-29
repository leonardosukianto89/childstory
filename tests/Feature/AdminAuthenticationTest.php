<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_stores_a_hash_instead_of_plaintext_password(): void
    {
        $this->seed(AdminUserSeeder::class);

        $admin = User::where('email', 'yuckzzzz89@gmail.com')->firstOrFail();

        $this->assertNotSame('admin123!', $admin->getRawOriginal('password'));
        $this->assertTrue(Hash::check('admin123!', $admin->password));
        $this->assertTrue($admin->is_admin);
    }

    public function test_admin_can_log_in_and_access_dashboard(): void
    {
        $this->seed(AdminUserSeeder::class);

        $response = $this->post('/login', [
            'email' => 'yuckzzzz89@gmail.com',
            'password' => 'admin123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'yuckzzzz89@gmail.com')->firstOrFail());
        $this->get('/dashboard')->assertOk();
    }

    public function test_regular_user_cannot_access_dashboard(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertForbidden();
    }

    public function test_authenticated_user_is_redirected_to_dashboard_from_public_entry_points(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect(route('dashboard'));

        $this->actingAs($admin)
            ->get('/login')
            ->assertRedirect(route('dashboard'));
    }
}

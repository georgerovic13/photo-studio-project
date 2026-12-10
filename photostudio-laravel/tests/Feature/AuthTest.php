<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_can_register(): void
    {
        $response = $this->post(route('register.store'), [
            'first_name' => 'Carlos',
            'last_name' => 'Reyes',
            'email' => 'carlos.reyes@example.com',
            'phone' => '09171234567',
            'address' => 'Quezon City',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'carlos.reyes@example.com',
            'role' => UserRole::Client->value,
            'first_name' => 'Carlos',
            'last_name' => 'Reyes',
        ]);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'client@test.local',
            'password' => Hash::make('Secret@123'),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'client@test.local',
            'password' => 'Secret@123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_is_redirected_to_landing_page_and_sees_admin_navigation(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@test.local',
            'password' => Hash::make('Secret@123'),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'admin@test.local',
            'password' => 'Secret@123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($admin);

        // Landing page keeps session active and shows Admin navigation
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('admin.dashboard'), false)
            ->assertSee('Studio dashboard')
            ->assertSee('Sign out')
            ->assertDontSee('My dashboard');

        // Refreshing / revisiting landing page preserves session, and admin dashboard remains accessible
        $this->get(route('home'))->assertOk();
        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_client_is_redirected_to_landing_page_and_sees_client_navigation(): void
    {
        $client = User::factory()->create([
            'email' => 'client-nav@test.local',
            'password' => Hash::make('Secret@123'),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'client-nav@test.local',
            'password' => 'Secret@123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($client);

        // Landing page keeps session active and shows Client navigation without Admin links
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('client.dashboard'), false)
            ->assertSee('My dashboard')
            ->assertSee(route('client.profile.edit'), false)
            ->assertSee('Sign out')
            ->assertDontSee('Studio dashboard')
            ->assertDontSee(route('admin.dashboard'), false);

        // Refreshing / revisiting landing page preserves session, and client dashboard remains accessible
        $this->get(route('home'))->assertOk();
        $this->assertAuthenticatedAs($client);
        $this->get(route('client.dashboard'))->assertOk();
    }

    public function test_guest_sees_login_and_registration_options_on_landing_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertDontSee('Studio dashboard')
            ->assertDontSee('My dashboard');
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@test.local',
            'password' => Hash::make('Secret@123'),
            'is_active' => false,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'inactive@test.local',
            'password' => 'Secret@123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_client_cannot_access_admin_dashboard(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);

        $response = $this->actingAs($client)->get(route('admin.dashboard'));

        $response->assertStatus(403);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
    }

    public function test_guest_is_redirected_to_login_when_accessing_client_dashboard(): void
    {
        $response = $this->get(route('client.dashboard'));

        $response->assertRedirect(route('login'));
    }
}

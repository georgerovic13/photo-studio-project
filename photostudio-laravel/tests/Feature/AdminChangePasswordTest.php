<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_settings_page_shows_the_password_change_form(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Change Password')
            ->assertSee('Current Password')
            ->assertSee('New Password')
            ->assertSee('Confirm New Password')
            ->assertSee('Save Changes')
            ->assertSee('data-password-toggle', false);
    }

    public function test_admin_can_change_password_with_their_current_password(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'CurrentPass123!']);

        $response = $this->actingAs($admin)->put(route('admin.settings.password'), [
            'current_password' => 'CurrentPass123!',
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'NewSecurePass456!',
        ]);

        $response->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success', 'Password changed successfully.');
        $this->assertAuthenticatedAs($admin);
        $this->assertTrue(Hash::check('NewSecurePass456!', $admin->fresh()->password));
        $this->assertFalse(Hash::check('CurrentPass123!', $admin->fresh()->password));
    }

    public function test_admin_must_provide_the_correct_current_password(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'CurrentPass123!']);

        $this->actingAs($admin)->put(route('admin.settings.password'), [
            'current_password' => 'WrongPass123!',
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'NewSecurePass456!',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('CurrentPass123!', $admin->fresh()->password));
    }

    public function test_new_password_must_meet_strength_rules_and_be_confirmed(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'CurrentPass123!']);

        $this->actingAs($admin)->put(route('admin.settings.password'), [
            'current_password' => 'CurrentPass123!',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])->assertSessionHasErrors('password');

        $this->actingAs($admin)->put(route('admin.settings.password'), [
            'current_password' => 'CurrentPass123!',
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'DifferentPass789!',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('CurrentPass123!', $admin->fresh()->password));
    }

    public function test_clients_cannot_change_password_through_admin_settings(): void
    {
        $client = User::factory()->create(['password' => 'CurrentPass123!']);

        $this->actingAs($client)->put(route('admin.settings.password'), [
            'current_password' => 'CurrentPass123!',
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'NewSecurePass456!',
        ])->assertForbidden();

        $this->assertTrue(Hash::check('CurrentPass123!', $client->fresh()->password));
    }
}

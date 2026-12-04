<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_factor_users_are_redirected_to_the_challenge_before_authentication(): void
    {
        $user = User::factory()->create([
            'password' => 'Secret@123',
            'two_factor_secret' => Crypt::encrypt('test-secret'),
            'two_factor_recovery_codes' => Crypt::encrypt(json_encode(['backup-code'])),
            'two_factor_confirmed_at' => now(),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Secret@123',
        ]);

        $response->assertRedirect(route('two-factor.login'));
        $response->assertSessionHas('login.id', $user->id);
        $this->assertGuest();

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('Verify it’s you.');

        $this->post(route('two-factor.login.store'), [
            'recovery_code' => 'backup-code',
        ])->assertRedirect(route('client.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotContains('backup-code', $user->refresh()->recoveryCodes());
    }

    public function test_passkey_logins_require_an_active_account(): void
    {
        $user = User::factory()->create();
        $passkey = new Passkey;
        $passkey->user_id = $user->id;
        $passkey->setRelation('user', $user);

        $this->assertTrue(Passkeys::allowsLogin(request(), $passkey));

        $user->is_active = false;

        $this->assertFalse(Passkeys::allowsLogin(request(), $passkey));
    }

    public function test_account_security_page_and_navigation_are_removed(): void
    {
        $this->get('/account/security')->assertNotFound();
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Account security');

        $client = User::factory()->create();
        $this->actingAs($client)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertDontSee('Account security')
            ->assertDontSee('href="/account/security"', false);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Account security')
            ->assertDontSee('href="/account/security"', false);
    }

    public function test_login_response_routes_admins_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => 'Secret@123',
        ]);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'Secret@123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_logout_keeps_the_studio_home_redirect_and_success_message(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('success', 'You have been signed out.');

        $this->assertGuest();
    }
}

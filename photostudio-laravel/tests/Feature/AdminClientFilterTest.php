<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClientFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_client_directory_renders_automatic_filters_without_filter_button(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.clients.index'));

        $response->assertOk();
        $response->assertSee('Search client name, email, or phone...');
        $response->assertSee('id="clientStatusFilter"', false);
        $response->assertSee('All clients');
        $response->assertSee('Active accounts');
        $response->assertSee('Inactive accounts');
        $response->assertDontSee('>Filter<', false);
    }

    public function test_search_by_name_email_phone_and_status_work_together_via_ajax(): void
    {
        User::factory()->create([
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@example.com',
            'phone' => '09185550200',
            'is_active' => true,
        ]);
        User::factory()->create([
            'first_name' => 'Maria',
            'last_name' => 'Reyes',
            'email' => 'maria.reyes@example.com',
            'phone' => '09171112222',
            'is_active' => false,
        ]);
        User::factory()->create([
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'juan@example.com',
            'phone' => '09195550300',
            'is_active' => true,
        ]);

        // Status filter: inactive
        $this->actingAs($this->admin)
            ->get(route('admin.clients.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Maria Reyes')
            ->assertDontSee('Maria Santos')
            ->assertDontSee('Juan Dela Cruz');

        // Search by email
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.clients.index', ['q' => 'juan@example.com']))
            ->assertOk()
            ->assertDontSee('<html', false)
            ->assertSee('Juan Dela Cruz')
            ->assertDontSee('Maria Santos');

        // Search by phone
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.clients.index', ['q' => '09185550200']))
            ->assertOk()
            ->assertSee('Maria Santos')
            ->assertDontSee('Juan Dela Cruz');

        // Combined search + active status via AJAX
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.clients.index', ['q' => 'Maria', 'status' => 'active']))
            ->assertOk()
            ->assertSee('Maria Santos')
            ->assertDontSee('Maria Reyes')
            ->assertDontSee('Juan Dela Cruz');

        // Empty state
        $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.clients.index', ['q' => 'no-such-client']))
            ->assertOk()
            ->assertSee('No clients found matching your search.');
    }
}

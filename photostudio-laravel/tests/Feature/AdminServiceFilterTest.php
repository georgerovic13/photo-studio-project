<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminServiceFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_services_page_renders_automatic_filters_without_filter_button(): void
    {
        Service::factory()->create(['name' => 'Master Retouched Digital Photo', 'category' => 'Digital & Retouching']);

        $response = $this->actingAs($this->admin)->get(route('admin.services.index'));

        $response->assertOk();
        $response->assertSee('Search service name or description...');
        $response->assertSee('All Categories');
        $response->assertSee('Add Service');
        $response->assertSee(route('admin.services.create'));
        $response->assertSee('Digital & Retouching');
        $response->assertSee('0 booked');
        $response->assertDontSee('>Filter<', false);
    }

    public function test_search_by_name_description_slug_and_category_work_together_via_ajax(): void
    {
        $digitalPhoto = Service::factory()->create([
            'name' => 'Master Retouched Digital Photo',
            'slug' => 'master-retouched-digital-photo',
            'category' => 'Digital & Retouching',
            'description' => 'Magazine-grade retouching for one chosen photo.',
        ]);
        Service::factory()->create([
            'name' => 'Rush Editing',
            'slug' => 'rush-editing-turnaround',
            'category' => 'Digital & Retouching',
            'description' => 'Priority post-processing within 24 hours.',
        ]);
        Service::factory()->create([
            'name' => 'Digital Photo Frame',
            'slug' => 'digital-photo-frame',
            'category' => 'Prints & Keepsakes',
            'description' => 'Framed keepsake display.',
        ]);

        // Search by description
        $this->actingAs($this->admin)
            ->get(route('admin.services.index', ['search' => 'post-processing']))
            ->assertOk()
            ->assertSee('Rush Editing')
            ->assertDontSee('Master Retouched Digital Photo');

        // Search by slug
        $this->actingAs($this->admin)
            ->get(route('admin.services.index', ['search' => 'master-retouched-digital-photo']))
            ->assertOk()
            ->assertSee('Master Retouched Digital Photo')
            ->assertDontSee('Rush Editing');

        // Combined search + category via AJAX
        $ajaxResponse = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.services.index', [
                'search' => 'Digital Photo',
                'category' => 'Digital & Retouching',
            ]));

        $ajaxResponse->assertOk();
        $ajaxResponse->assertDontSee('<html', false);
        $ajaxResponse->assertSee('Master Retouched Digital Photo');
        $ajaxResponse->assertDontSee('Rush Editing');
        $ajaxResponse->assertDontSee('Digital Photo Frame');

        // Toggle service active status still works
        $this->actingAs($this->admin)
            ->patch(route('admin.services.toggle', $digitalPhoto))
            ->assertRedirect();

        $this->assertFalse($digitalPhoto->fresh()->is_active);
    }

    public function test_admin_can_delete_service_from_edit_page(): void
    {
        $service = Service::factory()->create(['name' => 'Temporary Test Service']);

        $this->actingAs($this->admin)
            ->get(route('admin.services.edit', $service))
            ->assertOk()
            ->assertSee('Delete Service')
            ->assertSee(route('admin.services.destroy', $service));

        $this->actingAs($this->admin)
            ->delete(route('admin.services.destroy', $service))
            ->assertRedirect(route('admin.services.index'));

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }
}

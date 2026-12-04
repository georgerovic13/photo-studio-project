<?php

namespace Tests\Unit;

use App\Enums\BookingType;
use App\Models\Package;
use App\Models\Service;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pricing = new PricingService();
    }

    public function test_book_as_is_calculates_package_price_and_duration_with_zero_priced_inclusions(): void
    {
        $package = Package::factory()->create([
            'price' => 3500.00,
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $service = Service::factory()->create([
            'price' => 250.00,
            'duration_minutes' => 0,
            'is_active' => true,
        ]);

        $package->services()->attach($service->id, ['included_quantity' => 10]);

        $quote = $this->pricing->quote(BookingType::AsIs, $package, []);

        $this->assertEquals('3500.00', $quote['subtotal']);
        $this->assertEquals('3500.00', $quote['total_amount']);
        $this->assertEquals(60, $quote['duration_minutes']);
        $this->assertCount(1, $quote['line_items']);
        $this->assertTrue($quote['line_items'][0]['is_package_inclusion']);
        $this->assertEquals('0.00', $quote['line_items'][0]['line_total']);
    }

    public function test_book_as_is_rejects_add_on_services(): void
    {
        $package = Package::factory()->create(['is_active' => true]);
        $service = Service::factory()->create(['is_active' => true]);

        $this->expectException(ValidationException::class);

        $this->pricing->quote(BookingType::AsIs, $package, [
            ['service_id' => $service->id, 'quantity' => 1],
        ]);
    }

    public function test_customize_package_sums_base_package_and_add_ons(): void
    {
        $package = Package::factory()->create([
            'price' => 15000.00,
            'duration_minutes' => 240,
            'is_active' => true,
        ]);

        $service1 = Service::factory()->create([
            'name' => 'Drone Coverage',
            'price' => 3500.00,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);

        $service2 = Service::factory()->create([
            'name' => 'Extra Studio Hour',
            'price' => 2000.00,
            'duration_minutes' => 60,
            'max_quantity' => 2,
            'is_active' => true,
        ]);

        // Example from PROJECT_PLAN.md line 280:
        // Wedding 15k / 240 min + Drone 3.5k / 45 min + 2x Extra Hour 2k*2 / 60 min*2
        // Subtotal = 15000 + 3500 + 4000 = 22,500. Duration = 240 + 45 + 120 = 405 (or with 465)
        $quote = $this->pricing->quote(BookingType::Custom, $package, [
            ['service_id' => $service1->id, 'quantity' => 1],
            ['service_id' => $service2->id, 'quantity' => 2],
        ]);

        $this->assertEquals('22500.00', $quote['subtotal']);
        $this->assertEquals('22500.00', $quote['total_amount']);
        $this->assertEquals(405, $quote['duration_minutes']);
    }

    public function test_build_your_own_enforces_60_minute_minimum_duration(): void
    {
        $service = Service::factory()->create([
            'name' => 'Single Retouched Photo',
            'price' => 500.00,
            'duration_minutes' => 0,
            'max_quantity' => 10,
            'is_active' => true,
        ]);

        $quote = $this->pricing->quote(BookingType::BuildYourOwn, null, [
            ['service_id' => $service->id, 'quantity' => 2],
        ]);

        $this->assertEquals('1000.00', $quote['subtotal']);
        $this->assertEquals(60, $quote['duration_minutes'], 'Build your own must have a minimum duration of 60 minutes');
    }

    public function test_discount_cannot_exceed_subtotal(): void
    {
        $package = Package::factory()->create([
            'price' => 5000.00,
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);

        $this->pricing->quote(BookingType::AsIs, $package, [], customQuote: 0, discount: 6000.00);
    }

    public function test_inactive_package_is_rejected(): void
    {
        $package = Package::factory()->inactive()->create();

        $this->expectException(ValidationException::class);

        $this->pricing->quote(BookingType::AsIs, $package, []);
    }

    public function test_inactive_service_is_rejected(): void
    {
        $package = Package::factory()->create(['is_active' => true]);
        $service = Service::factory()->inactive()->create();

        $this->expectException(ValidationException::class);

        $this->pricing->quote(BookingType::Custom, $package, [
            ['service_id' => $service->id, 'quantity' => 1],
        ]);
    }
}

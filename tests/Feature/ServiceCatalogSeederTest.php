<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_applies_list_prices_and_price_types(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $this->assertSame('€ 15', Service::where('name', 'Piega')->sole()->priceLabel());
        $this->assertSame('da € 50', Service::where('name', 'Colpi di sole')->sole()->priceLabel());
        $this->assertSame('€ 3,50/g', Service::where('name', 'Nanoplastica')->sole()->priceLabel());
        $this->assertSame(10, Service::where('name', 'Colore flash')->sole()->duration);
    }

    public function test_renamed_services_keep_their_appointments(): void
    {
        $oldService = Service::factory()->create(['name' => 'Taglio donna', 'price' => 38]);
        $appointment = Appointment::factory()->for($oldService)->create();

        $this->seed(ServiceCatalogSeeder::class);

        $service = $appointment->refresh()->service;
        $this->assertSame('Taglio', $service->name);
        $this->assertSame('20.00', $service->price);
        $this->assertSame(0, Service::where('name', 'Taglio donna')->count());
    }

    public function test_running_it_twice_does_not_duplicate_services(): void
    {
        $this->seed(ServiceCatalogSeeder::class);
        $count = Service::count();

        $this->seed(ServiceCatalogSeeder::class);

        $this->assertSame($count, Service::count());
    }
}

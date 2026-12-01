<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_services_grouped_by_category_with_price_labels(): void
    {
        Service::factory()->create(['name' => 'Piega', 'category' => 'Styling', 'price' => 15]);
        Service::factory()->create(['name' => 'Colpi di sole', 'category' => 'Colore', 'price' => 50, 'pricing' => Service::PRICING_FROM]);
        Service::factory()->create(['name' => 'Cheratina', 'category' => 'Trattamenti', 'price' => 3.5, 'pricing' => Service::PRICING_PER_GRAM]);

        $this->get(route('services.index'))
            ->assertOk()
            ->assertSeeInOrder(['Colore', 'Colpi di sole', 'da € 50', 'Styling', 'Piega', '€ 15', 'Trattamenti', 'Cheratina', '€ 3,50/g']);
    }

    public function test_shows_only_staff_who_can_perform_each_service(): void
    {
        $piega = Service::factory()->create(['name' => 'Piega']);
        $taglio = Service::factory()->create(['name' => 'Taglio']);
        $alice = Staff::factory()->create(['name' => 'Alice', 'performs_all_services' => true]);
        $amira = Staff::factory()->create(['name' => 'Amira', 'performs_all_services' => false]);
        $amira->services()->attach($piega);

        $this->get(route('services.index'))
            ->assertViewHas('staffByService', fn ($staffByService) => $staffByService[$piega->id]->pluck('id')->all() === [$alice->id, $amira->id]
                && $staffByService[$taglio->id]->pluck('id')->all() === [$alice->id]);
    }
}

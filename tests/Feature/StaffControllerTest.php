<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_staff_alphabetically_with_role(): void
    {
        Staff::factory()->create(['name' => 'Patrizio', 'role' => 'Barber']);
        Staff::factory()->create(['name' => 'Alice', 'role' => 'Hair stylist']);

        $this->get(route('staff.index'))
            ->assertOk()
            ->assertSeeInOrder(['Alice', 'Hair stylist', 'Patrizio', 'Barber']);
    }

    public function test_index_counts_todays_and_total_appointments_per_person(): void
    {
        $person = Staff::factory()->create();
        Appointment::factory()->for($person)->count(2)->create(['date' => today()]);
        Appointment::factory()->for($person)->create(['date' => today()->subWeek()]);

        $this->get(route('staff.index'))
            ->assertOk()
            ->assertViewHas('staff', fn ($staff) => $staff->first()->today_appointments_count === 2
                && $staff->first()->appointments_count === 3);
    }
}

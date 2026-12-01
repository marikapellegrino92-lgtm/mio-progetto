<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_todays_appointments_by_default_and_hides_other_days(): void
    {
        Appointment::factory()->for(Customer::factory()->create(['name' => 'Cliente Di Oggi']))->create(['date' => today()]);
        Appointment::factory()->for(Customer::factory()->create(['name' => 'Cliente Di Domani']))->create(['date' => today()->addDay()]);

        $this->get(route('agenda'))
            ->assertOk()
            ->assertSee('Cliente Di Oggi')
            ->assertViewHas('appointmentsByStaff', fn ($groups) => $groups->flatten()->pluck('customer.name')->all() === ['Cliente Di Oggi']);
    }

    public function test_shows_the_requested_day(): void
    {
        Appointment::factory()->for(Customer::factory()->create(['name' => 'Cliente Di Domani']))->create(['date' => today()->addDay()]);

        $this->get(route('agenda', ['date' => today()->addDay()->toDateString()]))
            ->assertOk()
            ->assertSee('Cliente Di Domani')
            ->assertViewHas('date', fn ($date) => $date->isSameDay(today()->addDay()));
    }

    public function test_rejects_a_malformed_date(): void
    {
        $this->get(route('agenda', ['date' => '30/11/2026']))
            ->assertSessionHasErrors('date');
    }

    public function test_groups_appointments_under_the_assigned_staff_member(): void
    {
        $alice = Staff::factory()->create(['name' => 'Alice']);
        $patrizio = Staff::factory()->create(['name' => 'Patrizio']);
        Appointment::factory()->for($alice)->for(Customer::factory()->create(['name' => 'Cliente Di Alice']))->create(['date' => today()]);

        $this->get(route('agenda'))
            ->assertViewHas('appointmentsByStaff', fn ($groups) => $groups->get($alice->id)->count() === 1
                && $groups->get($patrizio->id) === null);
    }

    public function test_grid_covers_opening_hours_and_extends_for_early_or_late_appointments(): void
    {
        $this->get(route('agenda'))
            ->assertViewHas('startHour', 9)
            ->assertViewHas('endHour', 19);

        Appointment::factory()->create(['date' => today(), 'time' => '07:30']);
        Appointment::factory()->for(Service::factory()->create(['duration' => 90]))->create(['date' => today(), 'time' => '19:00']);

        $this->get(route('agenda'))
            ->assertViewHas('startHour', 7)
            ->assertViewHas('endHour', 21);
    }
}

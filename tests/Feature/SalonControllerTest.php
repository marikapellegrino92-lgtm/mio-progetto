<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalonControllerTest extends TestCase
{
    use RefreshDatabase;

    private function bookAppointment(Staff $staff, Service $service, string $time = '10:00')
    {
        return $this->post(route('appointments.store'), [
            'customer_id' => Customer::factory()->create()->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => today()->toDateString(),
            'time' => $time,
        ]);
    }

    public function test_booking_is_rejected_when_it_overlaps_an_appointment_of_the_same_staff(): void
    {
        $staff = Staff::factory()->create(['name' => 'Alice']);
        Appointment::factory()->for($staff)->for(Service::factory()->create(['duration' => 60]))
            ->create(['date' => today(), 'time' => '10:00']);

        $this->bookAppointment($staff, Service::factory()->create(['duration' => 30]), '10:30')
            ->assertSessionHasErrors(['time' => 'Alice ha già un appuntamento dalle 10:00 alle 11:00.']);

        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_booking_is_rejected_when_it_would_run_into_a_later_appointment(): void
    {
        $staff = Staff::factory()->create();
        Appointment::factory()->for($staff)->create(['date' => today(), 'time' => '11:00']);

        $this->bookAppointment($staff, Service::factory()->create(['duration' => 90]), '10:00')
            ->assertSessionHasErrors('time');
    }

    public function test_back_to_back_booking_is_accepted(): void
    {
        $staff = Staff::factory()->create();
        Appointment::factory()->for($staff)->for(Service::factory()->create(['duration' => 60]))
            ->create(['date' => today(), 'time' => '09:00']);

        $this->bookAppointment($staff, Service::factory()->create(), '10:00')->assertSessionHasNoErrors();

        $this->assertDatabaseCount('appointments', 2);
    }

    public function test_same_time_with_a_different_staff_member_is_accepted(): void
    {
        Appointment::factory()->for(Staff::factory()->create())->create(['date' => today(), 'time' => '10:00']);

        $this->bookAppointment(Staff::factory()->create(), Service::factory()->create(), '10:00')->assertSessionHasNoErrors();

        $this->assertDatabaseCount('appointments', 2);
    }

    public function test_booking_redirects_back_to_the_page_it_came_from(): void
    {
        $agendaUrl = route('agenda', ['date' => today()->toDateString()]);

        $this->from($agendaUrl)
            ->bookAppointment(Staff::factory()->create(), Service::factory()->create())
            ->assertRedirect($agendaUrl);
    }

    public function test_staff_performing_all_services_can_be_booked_for_any_service(): void
    {
        $staff = Staff::factory()->create(['performs_all_services' => true]);
        $service = Service::factory()->create(['name' => 'Taglio uomo']);

        $this->bookAppointment($staff, $service)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('appointments', ['staff_id' => $staff->id, 'service_id' => $service->id]);
    }

    public function test_restricted_staff_can_be_booked_for_an_assigned_service(): void
    {
        $staff = Staff::factory()->create(['performs_all_services' => false]);
        $service = Service::factory()->create(['name' => 'Piega']);
        $staff->services()->attach($service);

        $this->bookAppointment($staff, $service)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appointments', ['staff_id' => $staff->id, 'service_id' => $service->id]);
    }

    public function test_restricted_staff_is_rejected_for_an_unassigned_service(): void
    {
        $staff = Staff::factory()->create(['name' => 'Amira', 'performs_all_services' => false]);
        $staff->services()->attach(Service::factory()->create(['name' => 'Piega']));
        $haircut = Service::factory()->create(['name' => 'Taglio uomo']);

        $this->bookAppointment($staff, $haircut)
            ->assertSessionHasErrors(['service_id' => 'Amira non esegue il servizio “Taglio uomo”.']);

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_staff_page_lists_assigned_services_or_all_services(): void
    {
        Staff::factory()->create(['name' => 'Alice', 'performs_all_services' => true]);
        $amira = Staff::factory()->create(['name' => 'Amira', 'performs_all_services' => false]);
        $amira->services()->attach(Service::factory()->create(['name' => 'Balayage']));

        $this->get(route('staff.index'))
            ->assertOk()
            ->assertSeeInOrder(['Alice', 'Tutti i servizi', 'Amira', 'Balayage']);
    }
}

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

    private function bookAppointment(Staff $staff, Service $service, string $time = '10:00', array $extraServices = [])
    {
        return $this->post(route('appointments.store'), [
            'customer_id' => Customer::factory()->create()->id,
            'staff_id' => $staff->id,
            'service_ids' => [$service->id, ...array_map(fn (Service $extra) => $extra->id, $extraServices)],
            'date' => today()->toDateString(),
            'time' => $time,
        ]);
    }

    public function test_several_services_are_booked_back_to_back_with_the_same_staff_member(): void
    {
        $staff = Staff::factory()->create();
        $colore = Service::factory()->create(['duration' => 40]);
        $piega = Service::factory()->create(['duration' => 30]);

        $this->bookAppointment($staff, $colore, '10:00', [$piega])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '2 servizi aggiunti all\'agenda, dalle 10:00 alle 11:10.');

        $appointments = Appointment::orderBy('time')->get();
        $this->assertSame(['10:00', '10:40'], $appointments->pluck('time')->all());
        $this->assertSame([$colore->id, $piega->id], $appointments->pluck('service_id')->all());
        $this->assertCount(1, $appointments->pluck('booking_group')->unique());
        $this->assertNotNull($appointments->first()->booking_group);
    }

    public function test_several_services_are_rejected_when_the_total_time_overlaps_another_appointment(): void
    {
        $staff = Staff::factory()->create(['name' => 'Alice']);
        Appointment::factory()->for($staff)->for(Service::factory()->create(['duration' => 30]))
            ->create(['date' => today(), 'time' => '11:00']);

        // 40 + 30 = 70 minuti: dalle 10:00 arriverebbe alle 11:10.
        $this->bookAppointment($staff, Service::factory()->create(['duration' => 40]), '10:00', [Service::factory()->create(['duration' => 30])])
            ->assertSessionHasErrors(['time' => 'Alice ha già un appuntamento dalle 11:00 alle 11:30.']);

        $this->assertSame(1, Appointment::count());
    }

    public function test_several_services_are_rejected_when_the_staff_member_does_not_perform_one_of_them(): void
    {
        $amira = Staff::factory()->create(['name' => 'Amira', 'performs_all_services' => false]);
        $colore = Service::factory()->create(['name' => 'Colore']);
        $amira->services()->attach($colore);

        $this->bookAppointment($amira, $colore, '10:00', [Service::factory()->create(['name' => 'Taglio'])])
            ->assertSessionHasErrors(['service_ids' => 'Amira non esegue: Taglio.']);

        $this->assertSame(0, Appointment::count());
    }

    public function test_empty_extra_service_rows_are_ignored(): void
    {
        $service = Service::factory()->create();

        $this->post(route('appointments.store'), [
            'customer_id' => Customer::factory()->create()->id,
            'staff_id' => Staff::factory()->create()->id,
            'service_ids' => [$service->id, ''],
            'date' => today()->toDateString(),
            'time' => '10:00',
        ])->assertSessionHasNoErrors();

        $this->assertNull(Appointment::sole()->booking_group);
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
            ->assertSessionHasErrors(['service_ids' => 'Amira non esegue: Taglio uomo.']);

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

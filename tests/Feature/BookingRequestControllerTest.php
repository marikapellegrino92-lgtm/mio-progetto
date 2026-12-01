<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancel_deletes_an_online_booking(): void
    {
        $appointment = Appointment::factory()->create(['status' => 'Confermato', 'source' => 'online']);

        $this->delete(route('online-bookings.cancel', $appointment))->assertSessionHas('success');

        $this->assertModelMissing($appointment);
    }

    public function test_cancel_removes_every_service_of_a_multi_service_booking(): void
    {
        $first = Appointment::factory()->create(['source' => 'online', 'booking_group' => 'gruppo-1']);
        $second = Appointment::factory()->create(['source' => 'online', 'booking_group' => 'gruppo-1']);
        $other = Appointment::factory()->create(['source' => 'online', 'booking_group' => 'gruppo-2']);

        $this->delete(route('online-bookings.cancel', $first));

        $this->assertModelMissing($first);
        $this->assertModelMissing($second);
        $this->assertModelExists($other);
    }

    public function test_cancel_keeps_services_that_were_already_paid(): void
    {
        $unpaid = Appointment::factory()->create(['source' => 'online', 'booking_group' => 'gruppo-1']);
        $paid = Appointment::factory()->create(['source' => 'online', 'booking_group' => 'gruppo-1', 'payment_method' => 'contanti', 'paid_at' => now()]);

        $this->delete(route('online-bookings.cancel', $unpaid));

        $this->assertModelMissing($unpaid);
        $this->assertModelExists($paid);
    }

    public function test_cancel_refuses_appointments_made_in_the_salon(): void
    {
        $appointment = Appointment::factory()->create(['source' => 'salone']);

        $this->delete(route('online-bookings.cancel', $appointment))->assertStatus(422);

        $this->assertModelExists($appointment);
    }

    public function test_dashboard_lists_recent_upcoming_online_bookings(): void
    {
        Appointment::factory()->for(Customer::factory()->create(['name' => 'Prenotazione Online']))
            ->create(['source' => 'online', 'date' => today()->addDay()]);
        Appointment::factory()->create(['source' => 'salone', 'date' => today()->addDay()]);
        Appointment::factory()->create(['source' => 'online', 'date' => today()->subDay()]);
        Appointment::factory()->create(['source' => 'online', 'date' => today()->addDay(), 'created_at' => now()->subDays(8)]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Nuove prenotazioni online')
            ->assertViewHas('onlineBookings', fn ($bookings) => $bookings->map(fn ($group) => $group->first()->customer->name)->all() === ['Prenotazione Online']);
    }

    public function test_dashboard_shows_a_multi_service_booking_as_one_row(): void
    {
        $customer = Customer::factory()->create();
        Appointment::factory()->for($customer)->count(2)
            ->create(['source' => 'online', 'booking_group' => 'gruppo-1', 'date' => today()->addDay()]);

        $this->get(route('dashboard'))
            ->assertViewHas('onlineBookings', fn ($bookings) => $bookings->count() === 1 && $bookings->first()->count() === 2);
    }
}

<?php

namespace Tests\Feature;

use App\Mail\NewOnlineBooking;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OnlineBookingControllerTest extends TestCase
{
    use RefreshDatabase;

    private const WEDNESDAY = '2026-12-02';

    protected function setUp(): void
    {
        parent::setUp();

        // Martedì mattina: il giorno dopo (mercoledì) il salone è aperto 9–19.
        $this->travelTo(Carbon::parse('2026-12-01 08:00'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function bookingData(Service $service, array $overrides = []): array
    {
        return array_merge([
            'service_ids' => [$service->id],
            'staff_id' => null,
            'date' => self::WEDNESDAY,
            'time' => '10:00',
            'first_name' => 'marta',
            'last_name' => 'gallo',
            'phone' => '333 444 5555',
            'email' => 'marta@example.com',
            'privacy' => '1',
        ], $overrides);
    }

    public function test_offers_only_the_free_slots_of_the_chosen_staff_member(): void
    {
        $alice = Staff::factory()->create();
        $piega = Service::factory()->create(['duration' => 30]);
        Appointment::factory()->for($alice)->for(Service::factory()->create(['duration' => 60]))
            ->create(['date' => self::WEDNESDAY, 'time' => '10:00']);

        $this->get(route('booking.create', ['service_ids' => [$piega->id], 'staff_id' => $alice->id, 'date' => self::WEDNESDAY]))
            ->assertOk()
            ->assertViewHas('slots', fn ($slots) => $slots->first() === '09:00'
                && $slots->contains('09:30')
                && ! $slots->contains('10:00')
                && ! $slots->contains('10:30')
                && $slots->contains('11:00')
                && $slots->last() === '18:30');
    }

    public function test_without_preference_a_slot_is_free_if_any_capable_staff_member_is_free(): void
    {
        $alice = Staff::factory()->create();
        Staff::factory()->create();
        $piega = Service::factory()->create(['duration' => 30]);
        Appointment::factory()->for($alice)->for($piega)->create(['date' => self::WEDNESDAY, 'time' => '10:00']);

        $this->get(route('booking.create', ['service_ids' => [$piega->id], 'date' => self::WEDNESDAY]))
            ->assertViewHas('slots', fn ($slots) => $slots->contains('10:00'));
    }

    public function test_only_offers_staff_members_who_perform_the_service(): void
    {
        $alice = Staff::factory()->create(['performs_all_services' => true]);
        Staff::factory()->create(['performs_all_services' => false]);
        $taglio = Service::factory()->create();

        $this->get(route('booking.create', ['service_ids' => [$taglio->id]]))
            ->assertViewHas('eligibleStaff', fn ($staff) => $staff->pluck('id')->all() === [$alice->id]);
    }

    public function test_closed_day_shows_no_slots(): void
    {
        Staff::factory()->create();
        $service = Service::factory()->create();

        $this->get(route('booking.create', ['service_ids' => [$service->id], 'date' => '2026-12-06']))
            ->assertOk()
            ->assertViewHas('dateProblem', 'Il salone è chiuso in questo giorno.')
            ->assertViewHas('slots', fn ($slots) => $slots->isEmpty());
    }

    public function test_times_already_past_today_are_not_offered(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 15:10'));
        Staff::factory()->create();
        $service = Service::factory()->create(['duration' => 30]);

        $this->get(route('booking.create', ['service_ids' => [$service->id], 'date' => '2026-12-01']))
            ->assertViewHas('slots', fn ($slots) => $slots->first() === '15:30');
    }

    public function test_booking_creates_customer_and_an_already_confirmed_online_appointment(): void
    {
        $staff = Staff::factory()->create(['name' => 'Alice']);
        $service = Service::factory()->create(['name' => 'Piega']);

        $this->post(route('booking.store'), $this->bookingData($service))
            ->assertRedirect(route('booking.thanks'))
            ->assertSessionHas('booking', fn ($booking) => $booking['staff'] === 'Alice' && $booking['services'] === ['Piega']);

        $customer = Customer::sole();
        $this->assertSame('Marta Gallo', $customer->name);
        $this->assertSame('marta@example.com', $customer->email);
        $this->assertNotNull($customer->privacy_accepted_at);

        $appointment = Appointment::sole();
        $this->assertSame($customer->id, $appointment->customer_id);
        $this->assertSame($staff->id, $appointment->staff_id);
        $this->assertSame('Confermato', $appointment->status);
        $this->assertSame('online', $appointment->source);
        $this->assertSame('10:00', $appointment->time);
    }

    public function test_booking_with_a_known_phone_number_reuses_the_existing_customer(): void
    {
        Staff::factory()->create();
        $existing = Customer::factory()->create(['name' => 'Marta Gallo', 'phone' => '333 444 5555', 'email' => null]);

        $this->post(route('booking.store'), $this->bookingData(Service::factory()->create(), ['phone' => '3334445555']));

        $this->assertSame(1, Customer::count());
        $this->assertSame($existing->id, Appointment::sole()->customer_id);
        $this->assertSame('marta@example.com', $existing->refresh()->email);
    }

    public function test_booking_is_rejected_when_the_slot_was_taken_in_the_meantime(): void
    {
        $staff = Staff::factory()->create();
        $service = Service::factory()->create(['duration' => 30]);
        Appointment::factory()->for($staff)->for($service)->create(['date' => self::WEDNESDAY, 'time' => '10:00']);

        $this->post(route('booking.store'), $this->bookingData($service))
            ->assertSessionHasErrors(['time' => 'L\'orario scelto non è più disponibile. Scegline un altro.']);

        $this->assertSame(1, Appointment::count());
    }

    public function test_booking_is_rejected_when_it_would_end_after_closing_time(): void
    {
        Staff::factory()->create();
        $service = Service::factory()->create(['duration' => 30]);

        $this->post(route('booking.store'), $this->bookingData($service, ['time' => '18:45']))
            ->assertSessionHasErrors('time');

        $this->assertSame(0, Appointment::count());
    }

    public function test_booking_requires_privacy_consent_and_contact_details(): void
    {
        Staff::factory()->create();
        $service = Service::factory()->create();

        $this->post(route('booking.store'), $this->bookingData($service, ['privacy' => null, 'first_name' => '', 'phone' => 'abc']))
            ->assertSessionHasErrors([
                'privacy' => 'Per prenotare devi accettare l\'informativa privacy.',
                'first_name' => 'Questo campo è obbligatorio.',
                'phone' => 'Inserisci un numero di telefono valido.',
            ]);

        $this->assertSame(0, Customer::count());
    }

    public function test_with_several_services_slots_need_room_for_the_total_duration(): void
    {
        $alice = Staff::factory()->create();
        $colore = Service::factory()->create(['duration' => 40]);
        $piega = Service::factory()->create(['duration' => 30]);
        Appointment::factory()->for($alice)->for(Service::factory()->create(['duration' => 30]))
            ->create(['date' => self::WEDNESDAY, 'time' => '11:00']);

        // 70 minuti in tutto: alle 10:00 finirebbe alle 11:10, sopra l'appuntamento delle 11:00.
        $this->get(route('booking.create', ['service_ids' => [$colore->id, $piega->id], 'date' => self::WEDNESDAY]))
            ->assertOk()
            ->assertViewHas('totalDuration', 70)
            ->assertViewHas('slots', fn ($slots) => $slots->contains('09:30')
                && ! $slots->contains('10:00')
                && $slots->contains('11:30')
                && $slots->last() === '17:30');
    }

    public function test_with_several_services_only_staff_who_perform_all_of_them_are_offered(): void
    {
        $colore = Service::factory()->create();
        $taglio = Service::factory()->create();
        $alice = Staff::factory()->create(['performs_all_services' => true]);
        $amira = Staff::factory()->create(['performs_all_services' => false]);
        $amira->services()->attach($colore);

        $this->get(route('booking.create', ['service_ids' => [$colore->id, $taglio->id]]))
            ->assertViewHas('eligibleStaff', fn ($staff) => $staff->pluck('id')->all() === [$alice->id]);
    }

    public function test_booking_several_services_creates_back_to_back_appointments_in_one_request(): void
    {
        $staff = Staff::factory()->create();
        $colore = Service::factory()->create(['name' => 'Colore', 'duration' => 40]);
        $taglio = Service::factory()->create(['name' => 'Taglio', 'duration' => 30]);
        $piega = Service::factory()->create(['name' => 'Piega', 'duration' => 30]);

        $this->post(route('booking.store'), $this->bookingData($colore, ['service_ids' => [$colore->id, $taglio->id, $piega->id]]))
            ->assertRedirect(route('booking.thanks'))
            ->assertSessionHas('booking', fn ($booking) => $booking['services'] === ['Colore', 'Taglio', 'Piega']
                && str_ends_with($booking['when'], 'dalle 10:00 alle 11:40'));

        $appointments = Appointment::orderBy('time')->get();
        $this->assertSame(['10:00', '10:40', '11:10'], $appointments->pluck('time')->all());
        $this->assertSame([$colore->id, $taglio->id, $piega->id], $appointments->pluck('service_id')->all());
        $this->assertSame([$staff->id], $appointments->pluck('staff_id')->unique()->values()->all());
        $this->assertCount(1, $appointments->pluck('booking_group')->unique());
        $this->assertNotNull($appointments->first()->booking_group);
    }

    public function test_booking_rejects_the_same_service_twice(): void
    {
        Staff::factory()->create();
        $piega = Service::factory()->create();

        $this->post(route('booking.store'), $this->bookingData($piega, ['service_ids' => [$piega->id, $piega->id]]))
            ->assertSessionHasErrors('service_ids.1');

        $this->assertSame(0, Appointment::count());
    }

    public function test_packages_are_highlighted_and_listed_before_the_other_categories(): void
    {
        Service::factory()->create(['name' => 'Balayage', 'category' => 'Colore']);
        $package = Service::factory()->create(['name' => 'Colore, taglio e piega', 'category' => Service::CATEGORY_PACKAGES]);

        $this->get(route('booking.create'))
            ->assertOk()
            ->assertViewHas('packages', fn ($packages) => $packages->pluck('id')->all() === [$package->id])
            ->assertViewHas('servicesByCategory', fn ($categories) => $categories->keys()->first() === Service::CATEGORY_PACKAGES)
            ->assertSee(route('booking.create', ['service_ids' => [$package->id]]), escape: false);
    }

    public function test_booking_emails_the_salon_with_customer_and_services(): void
    {
        Mail::fake();
        config(['salon.notification_email' => 'salone@example.com']);
        Staff::factory()->create(['name' => 'Alice']);
        $colore = Service::factory()->create(['name' => 'Colore', 'duration' => 40]);
        $piega = Service::factory()->create(['name' => 'Piega', 'duration' => 30]);

        $this->post(route('booking.store'), $this->bookingData($colore, ['service_ids' => [$colore->id, $piega->id]]));

        Mail::assertSent(NewOnlineBooking::class, function (NewOnlineBooking $mail) {
            $mail->assertSeeInHtml('Marta Gallo');
            $mail->assertSeeInHtml('333 444 5555');
            $mail->assertSeeInOrderInHtml(['10:00', 'Colore', '10:40', 'Piega']);
            $mail->assertSeeInHtml('dalle 10:00 alle 11:10');

            return $mail->hasTo('salone@example.com')
                && $mail->hasReplyTo('marta@example.com')
                && $mail->hasSubject('Nuova prenotazione online: Marta Gallo, mer 2 dic alle 10:00');
        });
    }

    public function test_no_email_is_sent_when_the_salon_address_is_not_configured(): void
    {
        Mail::fake();
        config(['salon.notification_email' => null]);
        Staff::factory()->create();

        $this->post(route('booking.store'), $this->bookingData(Service::factory()->create()))
            ->assertRedirect(route('booking.thanks'));

        Mail::assertNothingSent();
    }

    public function test_booking_is_kept_even_if_the_salon_email_cannot_be_sent(): void
    {
        config(['salon.notification_email' => 'salone@example.com', 'mail.default' => 'mailer-inesistente']);
        Staff::factory()->create();

        $this->post(route('booking.store'), $this->bookingData(Service::factory()->create()))
            ->assertRedirect(route('booking.thanks'));

        $this->assertSame(1, Appointment::count());
    }

    public function test_thanks_page_without_a_booking_redirects_to_the_form(): void
    {
        $this->get(route('booking.thanks'))->assertRedirect(route('booking.create'));
    }
}

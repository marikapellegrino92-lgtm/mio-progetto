<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AppointmentPaymentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_without_amount_stores_the_list_price(): void
    {
        $appointment = Appointment::factory()->for(Service::factory()->create(['price' => 15]))->create();

        $this->patch(route('appointments.payment.update', $appointment), ['payment_method' => 'contanti']);

        $this->assertSame('15.00', $appointment->refresh()->amount);
    }

    public function test_payment_stores_the_amount_actually_paid(): void
    {
        $appointment = Appointment::factory()
            ->for(Service::factory()->create(['price' => 50, 'pricing' => Service::PRICING_FROM]))
            ->create();

        $this->patch(route('appointments.payment.update', $appointment), ['payment_method' => 'bancomat', 'amount' => '72.50']);

        $this->assertSame('72.50', $appointment->refresh()->amount);
    }

    public function test_per_gram_payment_multiplies_grams_by_the_price_per_gram(): void
    {
        $appointment = Appointment::factory()
            ->for(Service::factory()->create(['price' => 3.50, 'pricing' => Service::PRICING_PER_GRAM]))
            ->create();

        $this->patch(route('appointments.payment.update', $appointment), ['payment_method' => 'contanti', 'grams' => '30']);

        $this->assertSame('105.00', $appointment->refresh()->amount);
    }

    public function test_per_gram_payment_requires_the_grams_used(): void
    {
        $appointment = Appointment::factory()
            ->for(Service::factory()->create(['price' => 3.50, 'pricing' => Service::PRICING_PER_GRAM]))
            ->create();

        $this->patch(route('appointments.payment.update', $appointment), ['payment_method' => 'contanti', 'amount' => '50'])
            ->assertSessionHasErrors(['grams' => 'Indica quanti grammi sono stati usati.']);

        $this->assertNull($appointment->refresh()->payment_method);
    }

    public function test_rejects_a_negative_amount(): void
    {
        $appointment = Appointment::factory()->create();

        $this->patch(route('appointments.payment.update', $appointment), ['payment_method' => 'contanti', 'amount' => '-5'])
            ->assertSessionHasErrors(['amount' => 'Indica un importo valido.']);
    }

    public function test_registering_a_cash_payment_completes_the_appointment(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 18:45'));
        $appointment = Appointment::factory()->create(['status' => 'Confermato']);

        $this->from(route('cash-register'))
            ->patch(route('appointments.payment.update', $appointment), ['payment_method' => 'contanti'])
            ->assertRedirect(route('cash-register'))
            ->assertSessionHas('success');

        $appointment->refresh();
        $this->assertSame('contanti', $appointment->payment_method);
        $this->assertSame('Completato', $appointment->status);
        $this->assertTrue($appointment->paid_at->equalTo(Carbon::parse('2026-11-30 18:45')));
    }

    public function test_registering_a_card_payment_stores_bancomat(): void
    {
        $appointment = Appointment::factory()->create();

        $this->patch(route('appointments.payment.update', $appointment), ['payment_method' => 'bancomat']);

        $this->assertSame('bancomat', $appointment->refresh()->payment_method);
    }

    public function test_rejects_an_unknown_payment_method(): void
    {
        $appointment = Appointment::factory()->create(['status' => 'Confermato']);

        $this->patch(route('appointments.payment.update', $appointment), ['payment_method' => 'assegno'])
            ->assertSessionHasErrors(['payment_method' => 'Scegli contanti o bancomat.']);

        $appointment->refresh();
        $this->assertNull($appointment->payment_method);
        $this->assertSame('Confermato', $appointment->status);
    }

    public function test_cancelling_a_payment_reopens_the_appointment(): void
    {
        $appointment = Appointment::factory()->create(['status' => 'Completato', 'payment_method' => 'bancomat', 'paid_at' => now()]);

        $this->delete(route('appointments.payment.destroy', $appointment))->assertSessionHas('success');

        $appointment->refresh();
        $this->assertNull($appointment->payment_method);
        $this->assertNull($appointment->paid_at);
        $this->assertSame('Confermato', $appointment->status);
    }
}

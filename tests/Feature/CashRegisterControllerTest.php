<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashRegisterControllerTest extends TestCase
{
    use RefreshDatabase;

    private function appointment(int $price, ?string $paymentMethod, $date = null): Appointment
    {
        return Appointment::factory()
            ->for(Service::factory()->create(['price' => $price]))
            ->create([
                'date' => $date ?? today(),
                'payment_method' => $paymentMethod,
                'paid_at' => $paymentMethod ? now() : null,
                'status' => $paymentMethod ? 'Completato' : 'Confermato',
            ]);
    }

    public function test_totals_cash_and_card_payments_of_the_day_separately(): void
    {
        $this->appointment(30, 'contanti');
        $this->appointment(25, 'contanti');
        $this->appointment(85, 'bancomat');
        $this->appointment(40, null);
        $this->appointment(999, 'contanti', today()->subDay());

        $this->get(route('cash-register'))
            ->assertOk()
            ->assertViewHas('totalsByMethod', fn ($totals) => $totals['contanti']['total'] === 55.0
                && $totals['contanti']['count'] === 2
                && $totals['bancomat']['total'] === 85.0
                && $totals['bancomat']['count'] === 1)
            ->assertViewHas('paidTotal', 140.0)
            ->assertViewHas('paidCount', 3)
            ->assertViewHas('toCollectTotal', 40.0)
            ->assertViewHas('toCollectCount', 1);
    }

    public function test_totals_use_the_amount_actually_paid_over_the_list_price(): void
    {
        Appointment::factory()
            ->for(Service::factory()->create(['price' => 50, 'pricing' => Service::PRICING_FROM]))
            ->create(['date' => today(), 'payment_method' => 'bancomat', 'paid_at' => now(), 'amount' => 80, 'status' => 'Completato']);

        $this->get(route('cash-register'))
            ->assertViewHas('totalsByMethod', fn ($totals) => $totals['bancomat']['total'] === 80.0);
    }

    public function test_unpaid_per_gram_service_asks_for_grams_and_is_left_out_of_the_amount_to_collect(): void
    {
        Appointment::factory()
            ->for(Service::factory()->create(['price' => 3.50, 'pricing' => Service::PRICING_PER_GRAM]))
            ->create(['date' => today()]);

        $this->get(route('cash-register'))
            ->assertSee('name="grams"', escape: false)
            ->assertSee('€ 3,50/g')
            ->assertViewHas('toCollectTotal', 0.0)
            ->assertViewHas('toCollectCount', 1);
    }

    public function test_shows_the_requested_day(): void
    {
        $this->appointment(999, 'bancomat', today()->subDay());

        $this->get(route('cash-register', ['date' => today()->subDay()->toDateString()]))
            ->assertOk()
            ->assertViewHas('totalsByMethod', fn ($totals) => $totals['bancomat']['total'] === 999.0);
    }

    public function test_unpaid_appointments_offer_both_payment_buttons(): void
    {
        $this->appointment(40, null);

        $this->get(route('cash-register'))
            ->assertSee('value="contanti"', escape: false)
            ->assertSee('value="bancomat"', escape: false);
    }

    public function test_rejects_a_malformed_date(): void
    {
        $this->get(route('cash-register', ['date' => 'ieri']))->assertSessionHasErrors('date');
    }
}

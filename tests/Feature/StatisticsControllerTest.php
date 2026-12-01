<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StatisticsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-30 12:00'));
    }

    private function completed(Staff $staff, int $price, string $date, string $status = 'Completato'): void
    {
        Appointment::factory()
            ->for($staff)
            ->for(Service::factory()->create(['price' => $price]))
            ->create(['date' => $date, 'status' => $status]);
    }

    public function test_month_revenue_sums_only_completed_appointments_of_that_month(): void
    {
        $alice = Staff::factory()->create();
        $this->completed($alice, 100, '2026-11-02');
        $this->completed($alice, 50, '2026-11-30');
        $this->completed($alice, 999, '2026-11-15', 'Confermato');
        $this->completed($alice, 999, '2026-10-31');
        $this->completed($alice, 999, '2026-12-01');

        $this->get(route('statistics'))
            ->assertOk()
            ->assertViewHas('monthRevenue', 150.0)
            ->assertViewHas('monthCount', 2)
            ->assertViewHas('averageTicket', 75.0);
    }

    public function test_revenue_is_split_per_staff_member_with_share_of_the_total(): void
    {
        $alice = Staff::factory()->create(['name' => 'Alice']);
        $amira = Staff::factory()->create(['name' => 'Amira']);
        $patrizio = Staff::factory()->create(['name' => 'Patrizio']);
        $this->completed($alice, 120, '2026-11-10');
        $this->completed($alice, 30, '2026-11-11');
        $this->completed($amira, 50, '2026-11-12');

        $this->get(route('statistics'))
            ->assertViewHas('staffRows', function ($rows) use ($alice, $amira, $patrizio) {
                $byId = $rows->keyBy(fn ($row) => $row['staff']->id);

                return $rows->pluck('staff.name')->all() === ['Alice', 'Amira', 'Patrizio']
                    && $byId[$alice->id]['revenue'] === 150.0 && $byId[$alice->id]['count'] === 2 && $byId[$alice->id]['share'] === 75.0
                    && $byId[$amira->id]['revenue'] === 50.0 && $byId[$amira->id]['share'] === 25.0
                    && $byId[$patrizio->id]['revenue'] === 0.0 && $byId[$patrizio->id]['average'] === null;
            });
    }

    public function test_change_is_compared_with_the_previous_month(): void
    {
        $staff = Staff::factory()->create();
        $this->completed($staff, 200, '2026-10-15');
        $this->completed($staff, 250, '2026-11-15');

        $this->get(route('statistics'))->assertViewHas('changeFromPreviousMonth', 25.0);
    }

    public function test_trend_covers_the_twelve_months_up_to_the_selected_month(): void
    {
        $staff = Staff::factory()->create();
        $this->completed($staff, 80, '2026-03-05');
        $this->completed($staff, 999, '2025-06-30');
        $this->completed($staff, 999, '2026-07-01');

        $this->get(route('statistics', ['month' => '2026-06']))
            ->assertOk()
            ->assertViewHas('trend', fn ($trend) => $trend->count() === 12
                && $trend->first()['key'] === '2025-07'
                && $trend->last()['key'] === '2026-06'
                && $trend->firstWhere('key', '2026-03')['revenue'] === 80.0
                && $trend->sum('revenue') === 80.0);
    }

    public function test_rejects_a_malformed_month(): void
    {
        $this->get(route('statistics', ['month' => 'novembre']))->assertSessionHasErrors('month');
    }
}

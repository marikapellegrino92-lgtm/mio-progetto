<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_customers_alphabetically(): void
    {
        Customer::factory()->create(['name' => 'Zoe Verdi']);
        Customer::factory()->create(['name' => 'Anna Bianchi']);

        $this->get(route('customers.index'))
            ->assertOk()
            ->assertSeeInOrder(['Anna Bianchi', 'Zoe Verdi']);
    }

    public function test_index_search_filters_by_name_phone_or_email(): void
    {
        Customer::factory()->create(['name' => 'Giulia Romano', 'phone' => '348 111 2222', 'email' => 'giulia@example.com']);
        Customer::factory()->create(['name' => 'Luca Ferrari', 'phone' => '339 000 0000', 'email' => 'luca@example.com']);

        $this->get(route('customers.index', ['search' => 'Romano']))
            ->assertSee('Giulia Romano')->assertDontSee('Luca Ferrari');

        $this->get(route('customers.index', ['search' => '339 000']))
            ->assertSee('Luca Ferrari')->assertDontSee('Giulia Romano');

        $this->get(route('customers.index', ['search' => 'giulia@']))
            ->assertSee('Giulia Romano')->assertDontSee('Luca Ferrari');
    }

    public function test_index_does_not_show_archived_customers(): void
    {
        Customer::factory()->create(['name' => 'Cliente Attivo']);
        Customer::factory()->create(['name' => 'Cliente Archiviato'])->delete();

        $this->get(route('customers.index'))
            ->assertSee('Cliente Attivo')
            ->assertDontSee('Cliente Archiviato');
    }

    public function test_store_creates_customer_and_redirects_to_profile(): void
    {
        $response = $this->post(route('customers.store'), [
            'name' => 'Marta Gallo',
            'phone' => '333 444 5555',
            'email' => 'marta@example.com',
            'avatar_color' => '#aabbcc',
        ]);

        $customer = Customer::sole();
        $response->assertRedirect(route('customers.show', $customer));
        $this->assertSame('Marta Gallo', $customer->name);
        $this->assertSame('333 444 5555', $customer->phone);
        $this->assertSame('marta@example.com', $customer->email);
        $this->assertSame('#aabbcc', $customer->avatar_color);
    }

    public function test_store_rejects_missing_name_and_phone(): void
    {
        $this->post(route('customers.store'), ['avatar_color' => '#aabbcc'])
            ->assertSessionHasErrors([
                'name' => 'Questo campo è obbligatorio.',
                'phone' => 'Questo campo è obbligatorio.',
            ]);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_store_rejects_invalid_email(): void
    {
        $this->post(route('customers.store'), [
            'name' => 'Marta Gallo',
            'phone' => '333 444 5555',
            'email' => 'non-una-email',
            'avatar_color' => '#aabbcc',
        ])->assertSessionHasErrors(['email' => 'Inserisci un indirizzo email valido.']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_store_rejects_invalid_avatar_color(): void
    {
        $this->post(route('customers.store'), [
            'name' => 'Marta Gallo',
            'phone' => '333 444 5555',
            'avatar_color' => 'rosso',
        ])->assertSessionHasErrors(['avatar_color' => 'Scegli un colore valido.']);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_show_renders_history_and_sums_only_completed_appointments(): void
    {
        $customer = Customer::factory()->create();
        Appointment::factory()->for($customer)->for(Service::factory()->create(['name' => 'Balayage', 'price' => 110]))
            ->create(['status' => 'Completato']);
        Appointment::factory()->for($customer)->for(Service::factory()->create(['name' => 'Piega', 'price' => 22]))
            ->create(['status' => 'Completato']);
        Appointment::factory()->for($customer)->for(Service::factory()->create(['name' => 'Colore completo', 'price' => 85]))
            ->create(['status' => 'Confermato']);

        $this->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee(['Balayage', 'Piega', 'Colore completo'])
            ->assertViewHas('totalSpent', 132.0)
            ->assertViewHas('completedCount', 2);
    }

    public function test_update_changes_customer_details(): void
    {
        $customer = Customer::factory()->create(['name' => 'Nome Vecchio']);

        $this->put(route('customers.update', $customer), [
            'name' => 'Nome Nuovo',
            'phone' => '320 123 4567',
            'email' => '',
            'avatar_color' => '#123456',
        ])->assertRedirect(route('customers.show', $customer));

        $customer->refresh();
        $this->assertSame('Nome Nuovo', $customer->name);
        $this->assertSame('320 123 4567', $customer->phone);
        $this->assertNull($customer->email);
    }

    public function test_destroy_archives_customer_and_keeps_appointment_history(): void
    {
        $customer = Customer::factory()->create();
        $appointment = Appointment::factory()->for($customer)->create();

        $this->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'));

        $this->assertSoftDeleted($customer);
        $this->assertModelExists($appointment);
    }

    public function test_dashboard_still_renders_appointments_of_archived_customers(): void
    {
        $customer = Customer::factory()->create(['name' => 'Cliente Archiviato']);
        Appointment::factory()->for($customer)->create(['date' => today()]);
        $customer->delete();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Cliente Archiviato');
    }

    public function test_new_appointment_is_rejected_for_archived_customer(): void
    {
        $customer = Customer::factory()->create();
        $customer->delete();

        $this->post(route('appointments.store'), [
            'customer_id' => $customer->id,
            'staff_id' => Staff::factory()->create()->id,
            'service_ids' => [Service::factory()->create()->id],
            'date' => today()->toDateString(),
            'time' => '10:00',
        ])->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('appointments', 0);
    }
}

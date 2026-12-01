<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use Illuminate\Database\Seeder;

class SalonSeeder extends Seeder
{
    public function run(): void
    {
        $staff = collect([
            ['name' => 'Alice', 'role' => 'Hair stylist', 'initials' => 'AL', 'color' => '#b88973'],
            ['name' => 'Patrizio', 'role' => 'Barber', 'initials' => 'PA', 'color' => '#526b61'],
            ['name' => 'Amira', 'role' => 'Color specialist', 'initials' => 'AM', 'color' => '#a08aa8', 'performs_all_services' => false],
        ]);
        $staff = $staff->map(fn (array $item) => Staff::create($item));

        $customers = collect([
            ['name' => 'Giulia Romano', 'phone' => '348 123 4567', 'avatar_color' => '#d9a88d'],
            ['name' => 'Francesca Moretti', 'phone' => '347 456 7890', 'avatar_color' => '#93aaa0'],
            ['name' => 'Luca Ferrari', 'phone' => '339 654 3210', 'avatar_color' => '#8e7c91'],
            ['name' => 'Anna Esposito', 'phone' => '366 234 5678', 'avatar_color' => '#c4a68a'],
            ['name' => 'Davide Greco', 'phone' => '320 987 6543', 'avatar_color' => '#788fa4'],
        ]);
        $customers = $customers->map(fn (array $item) => Customer::create($item));

        $this->call(ServiceCatalogSeeder::class);
        $services = Service::all()->keyBy('name');

        // Amira esegue solo colore e piega.
        $staff[2]->services()->sync(
            $services->whereIn('name', ['Colore', 'Colore intero', 'Piega'])->pluck('id')
        );

        $slots = [
            [0, 0, 'Taglio', '09:00', 'Completato'],
            [1, 2, 'Colore intero', '09:45', 'Completato'],
            [2, 1, 'Taglio', '10:30', 'Confermato'],
            [3, 0, 'Piega', '11:15', 'Confermato'],
            [4, 0, 'Colpi di sole', '12:30', 'Confermato'],
            [1, 0, 'Maschera elisir', '14:00', 'Confermato'],
            [0, 1, 'Piega', '15:30', 'In attesa'],
        ];

        foreach ($slots as [$customerIndex, $staffIndex, $serviceName, $time, $status]) {
            Appointment::create([
                'customer_id' => $customers[$customerIndex]->id,
                'staff_id' => $staff[$staffIndex]->id,
                'service_id' => $services[$serviceName]->id,
                'date' => now()->toDateString(),
                'time' => $time,
                'status' => $status,
            ]);
        }
    }
}

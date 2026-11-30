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
            ['name' => 'Sofia Ricci', 'role' => 'Hair stylist', 'initials' => 'SR', 'color' => '#b88973'],
            ['name' => 'Marco Bianchi', 'role' => 'Barber', 'initials' => 'MB', 'color' => '#526b61'],
            ['name' => 'Elena Conti', 'role' => 'Color specialist', 'initials' => 'EC', 'color' => '#a08aa8'],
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

        $services = collect([
            ['name' => 'Taglio donna', 'duration' => 45, 'price' => 38, 'category' => 'Taglio'],
            ['name' => 'Colore completo', 'duration' => 120, 'price' => 85, 'category' => 'Colore'],
            ['name' => 'Piega', 'duration' => 30, 'price' => 22, 'category' => 'Styling'],
            ['name' => 'Taglio uomo', 'duration' => 30, 'price' => 25, 'category' => 'Taglio'],
            ['name' => 'Balayage', 'duration' => 150, 'price' => 110, 'category' => 'Colore'],
            ['name' => 'Trattamento nutriente', 'duration' => 40, 'price' => 30, 'category' => 'Trattamenti'],
        ]);
        $services = $services->map(fn (array $item) => Service::create($item));

        $slots = [
            [0, 0, 0, '09:00', 'Completato'],
            [1, 2, 1, '09:45', 'Completato'],
            [2, 1, 3, '10:30', 'Confermato'],
            [3, 0, 2, '11:15', 'Confermato'],
            [4, 2, 4, '12:30', 'Confermato'],
            [1, 0, 5, '14:00', 'Confermato'],
            [0, 1, 2, '15:30', 'In attesa'],
        ];

        foreach ($slots as [$customerIndex, $staffIndex, $serviceIndex, $time, $status]) {
            Appointment::create([
                'customer_id' => $customers[$customerIndex]->id,
                'staff_id' => $staff[$staffIndex]->id,
                'service_id' => $services[$serviceIndex]->id,
                'date' => now()->toDateString(),
                'time' => $time,
                'status' => $status,
            ]);
        }
    }
}

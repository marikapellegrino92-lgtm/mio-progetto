<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Listino prezzi del salone. Si può rilanciare quando cambiano i prezzi:
 * php artisan db:seed --class=ServiceCatalogSeeder
 */
class ServiceCatalogSeeder extends Seeder
{
    /** Servizi rinominati: vecchio nome => nuovo nome (così gli appuntamenti esistenti restano collegati). */
    private const RENAMED = [
        'Taglio donna' => 'Taglio',
        'Colore completo' => 'Colore intero',
    ];

    /**
     * [nome, categoria, durata in minuti, prezzo, tipo di prezzo]
     */
    private const CATALOG = [
        ['Piega', 'Styling', 30, 15, Service::PRICING_FIXED],
        ['Piega Ylumia', 'Styling', 45, 17, Service::PRICING_FIXED],
        ['Permanente', 'Styling', 90, 40, Service::PRICING_FIXED],
        ['Taglio', 'Taglio', 30, 20, Service::PRICING_FIXED],
        ['Colore', 'Colore', 40, 25, Service::PRICING_FIXED],
        ['Colore intero', 'Colore', 40, 40, Service::PRICING_FIXED],
        ['Colore flash', 'Colore', 10, 30, Service::PRICING_FIXED],
        ['Pigmenti ballon', 'Colore', 30, 25, Service::PRICING_FIXED],
        ['Tonalizzante', 'Colore', 20, 20, Service::PRICING_FIXED],
        ['Colore, taglio e piega', Service::CATEGORY_PACKAGES, 90, 60, Service::PRICING_FIXED],
        ['Colpi di sole', 'Colore', 90, 50, Service::PRICING_FROM],
        ['Schiariture', 'Colore', 120, 90, Service::PRICING_FROM],
        ['Maschera elisir', 'Trattamenti', 15, 15, Service::PRICING_FIXED],
        ['Botox', 'Trattamenti', 45, 25, Service::PRICING_FIXED],
        ['Laminazione', 'Trattamenti', 60, 90, Service::PRICING_FIXED],
        ['Nanoplastica', 'Trattamenti', 120, 3.50, Service::PRICING_PER_GRAM],
        ['Cheratina', 'Trattamenti', 120, 3.50, Service::PRICING_PER_GRAM],
        ['Trecce', 'Acconciature', 30, 15, Service::PRICING_FIXED],
        ['Acconciatura', 'Acconciature', 60, 60, Service::PRICING_FIXED],
        ['Acconciatura sposa', 'Sposa', 120, 350, Service::PRICING_FIXED],
        ['Prova acconciatura sposa', 'Sposa', 90, 40, Service::PRICING_FIXED],
    ];

    public function run(): void
    {
        foreach (self::RENAMED as $oldName => $newName) {
            if (! Service::where('name', $newName)->exists()) {
                Service::where('name', $oldName)->update(['name' => $newName]);
            }
        }

        foreach (self::CATALOG as [$name, $category, $duration, $price, $pricing]) {
            Service::updateOrCreate(
                ['name' => $name],
                ['category' => $category, 'duration' => $duration, 'price' => $price, 'pricing' => $pricing],
            );
        }
    }
}

<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    /** Prezzo fisso. */
    public const PRICING_FIXED = 'fixed';

    /** Prezzo minimo ("da € 50"): l'importo finale si decide in cassa. */
    public const PRICING_FROM = 'from';

    /** Prezzo al grammo: l'importo si calcola in cassa dai grammi usati. */
    public const PRICING_PER_GRAM = 'per_gram';

    protected $fillable = ['name', 'duration', 'price', 'category', 'pricing'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function isPricedPerGram(): bool
    {
        return $this->pricing === self::PRICING_PER_GRAM;
    }

    /**
     * Prezzo da listino, es. "€ 15", "da € 50", "€ 3,50/g".
     */
    public function priceLabel(): string
    {
        $price = (float) $this->price;
        $formatted = '€ '.number_format($price, fmod($price, 1) == 0.0 ? 0 : 2, ',', '.');

        return match ($this->pricing) {
            self::PRICING_FROM => "da {$formatted}",
            self::PRICING_PER_GRAM => "{$formatted}/g",
            default => $formatted,
        };
    }
}

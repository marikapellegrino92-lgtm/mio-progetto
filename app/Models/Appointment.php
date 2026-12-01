<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    public const STATUS_COMPLETED = 'Completato';

    public const STATUS_CONFIRMED = 'Confermato';

    public const STATUS_PENDING = 'In attesa';

    public const SOURCE_SALON = 'salone';

    public const SOURCE_ONLINE = 'online';

    /** Metodi di pagamento accettati in cassa: valore salvato => etichetta. */
    public const PAYMENT_METHODS = [
        'contanti' => 'Contanti',
        'bancomat' => 'Bancomat',
    ];

    protected $fillable = ['customer_id', 'staff_id', 'service_id', 'date', 'time', 'status', 'reminder_sent', 'payment_method', 'paid_at', 'amount', 'source', 'booking_group'];

    protected function casts(): array
    {
        return ['date' => 'date', 'reminder_sent' => 'boolean', 'paid_at' => 'datetime', 'amount' => 'decimal:2'];
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date->toDateString().' '.$this->time);
    }

    public function endsAt(): Carbon
    {
        return $this->startsAt()->addMinutes($this->service->duration);
    }

    /**
     * Vero se l'appuntamento occupa anche solo in parte l'intervallo [start, end).
     * Appuntamenti uno dopo l'altro (10:00–11:00 e 11:00–12:00) non si sovrappongono.
     */
    public function overlaps(Carbon $start, Carbon $end): bool
    {
        return $start->lt($this->endsAt()) && $this->startsAt()->lt($end);
    }

    /**
     * L'importo dell'appuntamento: quello pagato se registrato, altrimenti il prezzo di listino.
     * Null per i servizi al grammo non ancora pagati, perché l'importo non è ancora noto.
     */
    public function chargedAmount(): ?float
    {
        if ($this->amount !== null) {
            return (float) $this->amount;
        }

        return $this->service->isPricedPerGram() ? null : (float) $this->service->price;
    }

    public function isPaid(): bool
    {
        return $this->payment_method !== null;
    }

    public function paymentMethodLabel(): ?string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? null;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}

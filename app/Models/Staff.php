<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\StaffFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Staff extends Model
{
    /** @use HasFactory<StaffFactory> */
    use HasFactory;

    protected $fillable = ['name', 'role', 'initials', 'color', 'performs_all_services'];

    protected function casts(): array
    {
        return ['performs_all_services' => 'boolean'];
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * The services this person is limited to. Ignored when performs_all_services is true.
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    public function canPerform(Service $service): bool
    {
        return $this->performs_all_services || $this->services->contains($service);
    }

    /**
     * Il primo appuntamento di questa persona che si sovrappone all'intervallo, se c'è.
     */
    public function conflictingAppointment(Carbon $start, Carbon $end): ?Appointment
    {
        return $this->appointments()
            ->with('service')
            ->whereDate('date', $start)
            ->get()
            ->first(fn (Appointment $appointment) => $appointment->overlaps($start, $end));
    }
}

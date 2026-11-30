<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Staff extends Model
{
    protected $fillable = ['name', 'role', 'initials', 'color'];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}

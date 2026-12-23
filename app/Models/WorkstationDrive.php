<?php

namespace App\Models;

// File: app/Models/WorkstationDrive.php  (FILE BARU — R-01)
// Drive/storage sebuah PC, contoh: C · 256 GB · SSD.

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkstationDrive extends Model
{
    protected $fillable = ['workstation_id', 'letter', 'capacity', 'type', 'sort'];

    public function workstation(): BelongsTo
    {
        return $this->belongsTo(Workstation::class);
    }

    public function getLabelAttribute(): string
    {
        return trim("{$this->letter}: {$this->capacity} {$this->type}");
    }
}

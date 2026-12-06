<?php

namespace App\Models;

// File: app/Models/EquipmentMovement.php  (FILE BARU)

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class EquipmentMovement extends Model
{
    protected $fillable = [
        'movable_type', 'movable_id', 'from_room_id', 'to_room_id', 'moved_at', 'reason', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'moved_at' => 'date',
        ];
    }

    public function movable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function fromRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'from_room_id')->withTrashed();
    }

    public function toRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'to_room_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
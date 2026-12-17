<?php

namespace App\Models;

// File: app/Models/ReminderLog.php  (FILE BARU)

use Illuminate\Database\Eloquent\Model;

class ReminderLog extends Model
{
    protected $fillable = ['key', 'title', 'sent_at'];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }
}
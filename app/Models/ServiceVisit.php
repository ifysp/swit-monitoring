<?php

namespace App\Models;

// File: app/Models/ServiceVisit.php  (FILE BARU — R-03)
// Catatan kunjungan / troubleshoot ke customer.

use App\Enums\VisitResult;
use App\Enums\VisitType;
use App\Models\Concerns\CascadesSoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ServiceVisit extends Model
{
    use CascadesSoftDeletes;
    use SoftDeletes;

    protected $fillable = [
        'customer_id', 'room_id', 'installation_id', 'visited_at', 'started_at', 'ended_at', 'type', 'technician',
        'complaint', 'action_taken', 'result', 'attachments', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'visited_at' => 'date',
            'type' => VisitType::class,
            'result' => VisitResult::class,
            'attachments' => 'array',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Ikut terhapus / dipulihkan bersama data ini. */
    public function cascadeDeletes(): array
    {
        return [];
    }

    protected static function booted(): void
    {
        static::creating(function (ServiceVisit $visit) {
            $visit->user_id ??= Auth::id();
        });
    }

    /** "09:00–11:30" (atau satu jam saja bila hanya jam mulai diisi). */
    public function getTimeRangeAttribute(): ?string
    {
        $start = $this->started_at ? substr((string) $this->started_at, 0, 5) : null;
        $end = $this->ended_at ? substr((string) $this->ended_at, 0, 5) : null;

        return match (true) {
            $start && $end => "{$start}–{$end}",
            (bool) $start => $start,
            (bool) $end => "s/d {$end}",
            default => null,
        };
    }
}

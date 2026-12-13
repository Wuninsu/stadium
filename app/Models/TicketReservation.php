<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'event_id', 'user_id', 'reservation_ref', 'contact_name', 'contact_email', 'quantity', 'status',
    'payment_reference', 'payment_amount', 'payment_currency', 'payment_status', 'paid_at',
    'checked_in_at', 'checked_in_by',
])]
class TicketReservation extends Model
{
    protected function casts(): array
    {
        return [
            'payment_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'checked_in_at' => 'datetime',
        ];
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'RSV-'.Str::upper(Str::random(8));
        } while (static::query()->where('reservation_ref', $reference)->exists());

        return $reference;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }
}

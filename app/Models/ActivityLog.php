<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    /** Only a created_at timestamp — these rows are never updated. */
    public $timestamps = false;

    protected $fillable = [
        'event', 'user_id', 'session_id', 'ip', 'user_agent', 'url',
        'country', 'region', 'city', 'geo_resolved', 'meta', 'created_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'geo_resolved' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Human label for the event type. */
    public function eventLabel(): string
    {
        return match ($this->event) {
            'add_to_cart'   => 'Add to Cart',
            'checkout_view' => 'Reached Checkout',
            'place_order'   => 'Placed Order',
            default         => ucwords(str_replace('_', ' ', $this->event)),
        };
    }

    /** Tailwind colour token for the event badge. */
    public function eventColor(): string
    {
        return match ($this->event) {
            'add_to_cart'   => 'amber',
            'checkout_view' => 'blue',
            'place_order'   => 'emerald',
            default         => 'gray',
        };
    }

    /** "City, Country" if resolved, else null. */
    public function location(): ?string
    {
        $parts = array_filter([$this->city, $this->country]);
        return $parts ? implode(', ', $parts) : null;
    }
}

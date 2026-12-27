<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerConsent extends Model
{
    public const POLICY_VERSION = '2026-12-27-v1';

    protected $fillable = [
        'customer_id',
        'purpose',
        'granted',
        'policy_version',
        'channel',
        'recorded_by',
        'ip_address',
        'notes',
    ];

    protected $casts = [
        'granted' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Check whether the latest append-only consent record for a purpose is granted.
     */
    public static function hasActiveConsent(int $customerId, string $purpose): bool
    {
        $latest = self::where('customer_id', $customerId)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        return (bool) ($latest && $latest->granted);
    }
}

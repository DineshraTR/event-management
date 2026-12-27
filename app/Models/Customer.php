<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class Customer extends Model
{
    protected $fillable = [
        'name', 'company_name', 'email', 'phone', 'phone2',
        'address', 'city', 'postal_code', 'nic', 'nic_hash', 'dob',
        'notes', 'lead_source', 'is_active',
        'sms_opt_out', 'sms_opt_out_at',
        'processing_restricted', 'processing_restricted_at',
        'erased_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'dob' => 'date',
        'sms_opt_out' => 'boolean',
        'sms_opt_out_at' => 'datetime',
        'processing_restricted' => 'boolean',
        'processing_restricted_at' => 'datetime',
        'erased_at' => 'datetime',
    ];

    /**
     * Compute a deterministic HMAC-SHA256 blind index for exact NIC lookups.
     */
    public static function hashNic(?string $nic): ?string
    {
        $normalized = strtoupper(trim((string) $nic));
        if ($normalized === '') {
            return null;
        }

        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }

    /**
     * Encrypt NIC at rest with dual-read fallback for legacy plaintext rows.
     */
    protected function nic(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): ?string {
                if ($value === null || $value === '') {
                    return $value;
                }
                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException) {
                    // Legacy plaintext row prior to encryption migration
                    return $value;
                }
            },
            set: function (?string $value): array {
                $trimmed = $value !== null ? trim($value) : null;
                if ($trimmed === null || $trimmed === '') {
                    return ['nic' => null, 'nic_hash' => null];
                }

                return [
                    'nic' => Crypt::encryptString($trimmed),
                    'nic_hash' => self::hashNic($trimmed),
                ];
            }
        );
    }

    public function consents(): HasMany
    {
        return $this->hasMany(CustomerConsent::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function cheques(): HasMany
    {
        return $this->hasMany(Cheque::class);
    }

    public function smsLogs(): HasMany
    {
        return $this->hasMany(SmsLog::class);
    }

    public function getTotalPaidAttribute(): float
    {
        return $this->payments()->sum('amount');
    }

    public function getTotalDueAttribute(): float
    {
        return $this->orders()->sum('balance');
    }
}

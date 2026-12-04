<?php

namespace App\Models;

use App\Services\SmsQuotaService;
use Illuminate\Database\Eloquent\Model;

class SmsQuota extends Model
{
    protected $table = 'sms_quota';

    protected $fillable = [
        'monthly_limit',
        'current_qty',
        'period',
        'status',
    ];

    protected $casts = [
        'monthly_limit' => 'integer',
        'current_qty' => 'integer',
    ];

    /**
     * Get or create the SMS quota record for the current month / period,
     * automatically deactivating any expired or exhausted quotas.
     */
    public static function getCurrentQuota(): self
    {
        return SmsQuotaService::getCurrentQuota();
    }

    /**
     * Remaining SMS available in the current quota.
     */
    public function getRemainingAttribute(): int
    {
        return max(0, (int)$this->monthly_limit - (int)$this->current_qty);
    }

    /**
     * Check if quota is for the current month, active, and has enough units remaining.
     */
    public function isAvailable(int $requiredUnits = 1): bool
    {
        if ($this->period !== SmsQuotaService::currentPeriod()) {
            return false;
        }

        if ($this->status !== 'active') {
            return false;
        }

        if ($this->current_qty >= $this->monthly_limit) {
            return false;
        }

        return ($this->current_qty + $requiredUnits) <= $this->monthly_limit;
    }
}

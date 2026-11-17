<?php

namespace App\Models;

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
     * Get or create the SMS quota record for the current month / period.
     */
    public static function getCurrentQuota(): self
    {
        $currentPeriod = now()->format('Y-m');

        $quota = self::where('period', $currentPeriod)->first();

        if (!$quota) {
            // Carry forward limit from last quota if exists, else default to 2000
            $lastQuota = self::latest('id')->first();
            $limit = $lastQuota ? $lastQuota->monthly_limit : 2000;

            $quota = self::create([
                'monthly_limit' => $limit,
                'current_qty' => 0,
                'period' => $currentPeriod,
                'status' => 'active',
            ]);
        }

        return $quota;
    }

    /**
     * Remaining SMS available in the current quota.
     */
    public function getRemainingAttribute(): int
    {
        return max(0, (int)$this->monthly_limit - (int)$this->current_qty);
    }

    /**
     * Check if quota is active and has enough units remaining.
     */
    public function isAvailable(int $requiredUnits = 1): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->current_qty >= $this->monthly_limit) {
            return false;
        }

        return ($this->current_qty + $requiredUnits) <= $this->monthly_limit;
    }
}

<?php

namespace App\Services;

use App\Models\SmsQuota;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Standalone SMS Quota Management & Auto-Deactivation Service.
 *
 * Portable across Laravel projects. Handles:
 * 1. Auto-deactivating any quota whose period (YYYY-MM) is no longer the current month.
 * 2. Auto-deactivating any quota whose current_qty has reached or exceeded monthly_limit.
 * 3. Checking availability before sending SMS and consuming units after successful send.
 */
class SmsQuotaService
{
    /**
     * Get the current billing/quota period string (e.g. '2026-12').
     */
    public static function currentPeriod(): string
    {
        return now()->format('Y-m');
    }

    /**
     * Automatically deactivate all quota records that are either:
     * 1. Outside the current month's period (e.g. '2026-11' once '2026-12' begins), OR
     * 2. Have reached/exceeded their monthly_limit (current_qty >= monthly_limit).
     */
    public static function deactivateExpiredAndExhaustedQuotas(): int
    {
        if (!Schema::hasTable('sms_quota')) {
            return 0;
        }

        $currentPeriod = self::currentPeriod();

        return SmsQuota::where('status', '!=', 'deactive')
            ->where(function ($query) use ($currentPeriod) {
                $query->where('period', '!=', $currentPeriod)
                    ->orWhereColumn('current_qty', '>=', 'monthly_limit');
            })
            ->update([
                'status' => 'deactive',
                'updated_at' => now(),
            ]);
    }

    /**
     * Enforce deactivation rules on a specific SmsQuota instance.
     */
    public static function enforceStatus(SmsQuota $quota): SmsQuota
    {
        $isExpiredPeriod = $quota->period !== self::currentPeriod();
        $isLimitReached = $quota->current_qty >= $quota->monthly_limit;

        if (($isExpiredPeriod || $isLimitReached) && $quota->status !== 'deactive') {
            $quota->update(['status' => 'deactive']);
            $reason = $isExpiredPeriod
                ? "period '{$quota->period}' ended (current: " . self::currentPeriod() . ")"
                : "monthly limit reached ({$quota->current_qty}/{$quota->monthly_limit})";

            Log::warning("SMS Quota #{$quota->id} automatically deactivated: {$reason}.");
        }

        return $quota;
    }

    /**
     * Sync all quotas, deactivate expired/exhausted ones, and return the active/current month's quota.
     */
    public static function getCurrentQuota(): SmsQuota
    {
        self::deactivateExpiredAndExhaustedQuotas();

        $currentPeriod = self::currentPeriod();
        $quota = SmsQuota::where('period', $currentPeriod)->first();

        if (!$quota) {
            // Carry forward monthly_limit from the most recent quota record if available, else default to 2000
            $lastQuota = SmsQuota::latest('id')->first();
            $limit = $lastQuota ? (int) $lastQuota->monthly_limit : 2000;

            $quota = SmsQuota::create([
                'monthly_limit' => $limit,
                'current_qty' => 0,
                'period' => $currentPeriod,
                'status' => 'deactive',
            ]);
        }

        return self::enforceStatus($quota);
    }

    /**
     * Check if SMS sending is allowed for the required number of SMS units.
     * Automatically deactivates the quota if period expired or limit is reached/exceeded.
     *
     * @return array{allowed: bool, quota: SmsQuota, reason: ?string}
     */
    public static function canSend(int $requiredUnits = 1): array
    {
        $quota = self::getCurrentQuota();

        if ($quota->period !== self::currentPeriod()) {
            self::enforceStatus($quota);
            return [
                'allowed' => false,
                'quota' => $quota,
                'reason' => "SMS Quota period ({$quota->period}) has ended. SMS sending is deactivated.",
            ];
        }

        if ($quota->status === 'deactive' || $quota->current_qty >= $quota->monthly_limit) {
            self::enforceStatus($quota);
            return [
                'allowed' => false,
                'quota' => $quota,
                'reason' => "SMS Quota Exceeded. Monthly limit reached ({$quota->current_qty}/{$quota->monthly_limit}). SMS sending is deactivated.",
            ];
        }

        if (($quota->current_qty + $requiredUnits) > $quota->monthly_limit) {
            $quota->update(['status' => 'deactive']);
            return [
                'allowed' => false,
                'quota' => $quota,
                'reason' => "SMS Quota Exceeded. Message length requires {$requiredUnits} SMS, which exceeds remaining monthly limit ({$quota->remaining}/{$quota->monthly_limit}). SMS sending is deactivated.",
            ];
        }

        return [
            'allowed' => true,
            'quota' => $quota,
            'reason' => null,
        ];
    }

    /**
     * Increment consumed SMS units and auto-deactivate if the limit is reached or period expired.
     */
    public static function consume(SmsQuota $quota, int $units): SmsQuota
    {
        $quota->increment('current_qty', $units);
        $quota->refresh();

        return self::enforceStatus($quota);
    }

    /**
     * Ensure sms_quota table exists and initialize/sync records.
     * Takes initial count from sms_logs ONLY on first-time table initialization.
     */
    public static function ensureTableAndSync(): void
    {
        $tableWasCreated = false;

        if (!Schema::hasTable('sms_quota')) {
            Schema::create('sms_quota', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('monthly_limit')->default(2000)->comment('Max SMS allowed per month. Managed via DB only.');
                $table->unsignedInteger('current_qty')->default(0);
                $table->string('period', 20)->default(date('Y-m'))->index();
                $table->string('status', 20)->default('active')->index();
                $table->timestamps();
            });
            $tableWasCreated = true;
        }

        try {
            $currentPeriod = self::currentPeriod();
            $isInitialSetup = $tableWasCreated || (DB::table('sms_quota')->count() === 0);

            if ($isInitialSetup) {
                $initialConsumedUnits = 0;
                if (Schema::hasTable('sms_logs')) {
                    $existingLogs = DB::table('sms_logs')->get();
                    foreach ($existingLogs as $log) {
                        $len = mb_strlen($log->message ?? '', 'UTF-8');
                        $units = max(1, (int) ceil($len / 125));

                        DB::table('sms_logs')
                            ->where('id', $log->id)
                            ->update(['sms_count' => $units]);

                        $logPeriod = !empty($log->created_at) ? date('Y-m', strtotime($log->created_at)) : $currentPeriod;
                        if ($logPeriod === $currentPeriod && $log->status === 'sent') {
                            $initialConsumedUnits += $units;
                        }
                    }
                }

                $limit = 2000;
                $status = ($initialConsumedUnits >= $limit) ? 'deactive' : 'active';

                DB::table('sms_quota')->insert([
                    'monthly_limit' => $limit,
                    'current_qty' => $initialConsumedUnits,
                    'period' => $currentPeriod,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return;
            }

            // Routine sync: deactivate expired/exhausted quotas and ensure current month's row exists
            self::getCurrentQuota();
        } catch (\Throwable $e) {
            Log::warning('SmsQuotaService ensureTableAndSync: ' . $e->getMessage());
        }
    }
}

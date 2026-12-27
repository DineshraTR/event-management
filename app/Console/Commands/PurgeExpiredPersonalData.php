<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\SmsLog;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeExpiredPersonalData extends Command
{
    protected $signature = 'pdpa:purge-expired
                            {--dry-run : Report counts without deleting any records}
                            {--sms-days=365 : Retain SMS logs for this many days}
                            {--audit-days=730 : Retain audit logs for this many days}';

    protected $description = 'Purge expired SMS logs, audit logs, and stale sessions per PDPA s.9 storage limitation';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $smsCutoff = Carbon::now()->subDays(max(1, (int) $this->option('sms-days')));
        $auditCutoff = Carbon::now()->subDays(max(1, (int) $this->option('audit-days')));
        $sessionCutoff = Carbon::now()->subMinutes((int) config('session.lifetime', 120) * 2)->timestamp;

        $smsQuery = SmsLog::where('created_at', '<', $smsCutoff);
        $auditQuery = AuditLog::where('created_at', '<', $auditCutoff);
        $sessionQuery = DB::table(config('session.table', 'sessions'))->where('last_activity', '<', $sessionCutoff);

        $smsCount = $smsQuery->count();
        $auditCount = $auditQuery->count();
        $sessionCount = $sessionQuery->count();

        if ($dryRun) {
            $this->info("[DRY RUN] Would purge: {$smsCount} sms_logs (< {$smsCutoff->toDateString()}), {$auditCount} audit_logs (< {$auditCutoff->toDateString()}), {$sessionCount} expired sessions.");
            return Command::SUCCESS;
        }

        $smsQuery->delete();
        $auditQuery->delete();
        $sessionQuery->delete();

        $this->info("Purged: {$smsCount} sms_logs, {$auditCount} audit_logs, {$sessionCount} expired sessions.");
        return Command::SUCCESS;
    }
}

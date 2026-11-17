<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('sms_logs') && !Schema::hasColumn('sms_logs', 'sms_count')) {
            Schema::table('sms_logs', function (Blueprint $table) {
                $table->integer('sms_count')->default(1)->after('message');
            });
        }

        if (!Schema::hasTable('sms_quota')) {
            Schema::create('sms_quota', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('monthly_limit')->default(2000)->comment('Max SMS allowed per month. Managed via DB only.');
                $table->unsignedInteger('current_qty')->default(0);
                $table->string('period', 20)->default(date('Y-m'))->index();
                $table->string('status', 20)->default('active')->index();
                $table->timestamps();
            });

            // Calculate initial current_qty from existing old sms_logs ONLY on initial table creation
            $initialConsumedUnits = 0;
            $currentPeriod = date('Y-m');

            if (Schema::hasTable('sms_logs')) {
                $existingLogs = DB::table('sms_logs')->get();
                foreach ($existingLogs as $log) {
                    $len = mb_strlen($log->message ?? '', 'UTF-8');
                    $units = max(1, (int) ceil($len / 125));

                    DB::table('sms_logs')->where('id', $log->id)->update([
                        'sms_count' => $units,
                    ]);

                    $logPeriod = !empty($log->created_at) ? date('Y-m', strtotime($log->created_at)) : $currentPeriod;
                    if ($logPeriod === $currentPeriod && $log->status === 'sent') {
                        $initialConsumedUnits += $units;
                    }
                }
            }

            // Insert initial row for current period with calculated current_qty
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
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_quota');
        if (Schema::hasTable('sms_logs') && Schema::hasColumn('sms_logs', 'sms_count')) {
            Schema::table('sms_logs', function (Blueprint $table) {
                $table->dropColumn('sms_count');
            });
        }
    }
};

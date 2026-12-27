<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Widen nic column to hold encrypted ciphertext safely
            $table->text('nic')->nullable()->change();

            if (!Schema::hasColumn('customers', 'nic_hash')) {
                $table->string('nic_hash', 64)->nullable()->index()->after('nic');
            }
            if (!Schema::hasColumn('customers', 'sms_opt_out')) {
                $table->boolean('sms_opt_out')->default(false)->after('is_active');
            }
            if (!Schema::hasColumn('customers', 'sms_opt_out_at')) {
                $table->timestamp('sms_opt_out_at')->nullable()->after('sms_opt_out');
            }
            if (!Schema::hasColumn('customers', 'processing_restricted')) {
                $table->boolean('processing_restricted')->default(false)->after('sms_opt_out_at');
            }
            if (!Schema::hasColumn('customers', 'processing_restricted_at')) {
                $table->timestamp('processing_restricted_at')->nullable()->after('processing_restricted');
            }
            if (!Schema::hasColumn('customers', 'erased_at')) {
                $table->timestamp('erased_at')->nullable()->after('processing_restricted_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $cols = array_filter(
                ['nic_hash', 'sms_opt_out', 'sms_opt_out_at', 'processing_restricted', 'processing_restricted_at', 'erased_at'],
                fn (string $col) => Schema::hasColumn('customers', $col)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

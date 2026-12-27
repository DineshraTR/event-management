<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customer_consents')) {
            Schema::create('customer_consents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->string('purpose', 60)->index(); // e.g. transactional_sms, marketing_sms
                $table->boolean('granted');
                $table->string('policy_version', 30)->default('2026-12-27-v1');
                $table->string('channel', 40)->default('staff_form');
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'purpose', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_consents');
    }
};

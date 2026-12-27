<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('data_subject_requests')) {
            Schema::create('data_subject_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->string('requester_name');
                $table->string('requester_contact')->nullable();
                $table->string('requester_capacity', 30)->default('self'); // self, guardian, representative, heir
                $table->string('request_type', 30); // access, rectification, erasure, withdraw_consent, objection
                $table->string('status', 30)->default('received'); // received, in_progress, granted, refused
                $table->timestamp('identity_verified_at')->nullable();
                $table->date('received_at');
                $table->date('due_date'); // 21 working days under PDPA s.17(1)
                $table->timestamp('responded_at')->nullable();
                $table->text('refusal_reason')->nullable(); // Recorded per PDPA s.17(2)-(3)
                $table->boolean('appeal_rights_notified')->default(false); // PDPA s.19
                $table->unsignedBigInteger('handled_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['status', 'due_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('data_subject_requests');
    }
};

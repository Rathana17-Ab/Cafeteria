<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_agreements', function (Blueprint $table): void {
            $table->id();
            $table->string('agreement_code', 40)->unique();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->string('title', 180);
            $table->date('effective_from')->index();
            $table->date('effective_to')->nullable()->index();
            $table->decimal('fixed_rent_amount', 12, 2)->default(0.00);
            $table->string('rent_cycle', 24)->default('monthly');
            $table->string('commission_type', 24)->default('none');
            $table->unsignedInteger('commission_rate_bps')->default(0);
            $table->decimal('commission_fixed_amount', 12, 2)->default(0.00);
            $table->string('status', 24)->default('draft')->index();
            $table->text('terms_summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('terminated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('terminated_at')->nullable();
            $table->string('termination_reason', 255)->nullable();
            $table->foreignId('superseded_by_id')->nullable()->constrained('business_agreements')->nullOnDelete();
            $table->timestamps();

            $table->index(['counter_id', 'status', 'effective_from', 'effective_to'], 'agreements_counter_window_idx');
            $table->index(['vendor_id', 'status']);
        });

        Schema::create('business_agreement_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_agreement_id')->constrained('business_agreements')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('previous_status', 24)->nullable();
            $table->string('new_status', 24)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('notes', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['business_agreement_id', 'created_at'], 'agreement_logs_agreement_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_agreement_logs');
        Schema::dropIfExists('business_agreements');
    }
};

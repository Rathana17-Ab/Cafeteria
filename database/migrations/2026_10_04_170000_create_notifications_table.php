<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * In-app notifications.
 *
 * The order flow's one outward-facing signal is "your food is ready", so
 * students need somewhere to read it. Read receipts live here too, which lets a
 * badge show the unread count without a second query per notification.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // Every unread-notification query filters on these three columns,
            // usually for one user and one notifiable type.
            $table->index(['notifiable_id', 'notifiable_type', 'read_at'], 'notifications_unread_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('counter_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('counter_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('role', ['admin', 'staff'])->default('staff');
            $table->timestamps();

            $table->unique(['counter_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counter_users');
    }
};

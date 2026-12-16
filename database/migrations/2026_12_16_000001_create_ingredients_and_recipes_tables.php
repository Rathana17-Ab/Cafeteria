<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table): void {
            $table->id();
            $table->string('ownership_type', 32)->default('university_owned')->index();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('sku', 60);
            $table->string('name', 150);
            $table->string('category', 60)->nullable();
            $table->string('base_unit', 24)->default('pcs');
            // Monetary cost in minor units (cents) per 1 unit of base_unit.
            $table->decimal('standard_unit_cost', 12, 2)->default(0.00);
            $table->decimal('default_reorder_level', 12, 3)->default(0.000);
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['ownership_type', 'vendor_id', 'sku'], 'ingredients_owner_sku_idx');
            $table->unique(['vendor_id', 'sku'], 'ingredients_vendor_sku_unique');
        });

        Schema::create('recipes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->foreignId('counter_id')->constrained('counters')->restrictOnDelete();
            $table->decimal('yield_quantity', 10, 3)->default(1.000);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('enforce_stock')->default(false);
            $table->boolean('auto_disable_menu_item')->default(false);
            $table->string('notes', 500)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('menu_item_id');
            $table->index(['counter_id', 'is_active'], 'recipes_counter_active_idx');
        });

        Schema::create('recipe_ingredients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('recipe_id')->constrained('recipes')->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->decimal('quantity_required', 12, 3);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['recipe_id', 'ingredient_id'], 'recipe_ingredients_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('ingredients');
    }
};

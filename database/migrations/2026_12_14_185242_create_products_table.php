<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->integer('price');
            $table->integer('compare_at_price')->nullable();
            $table->integer('quantity')->default(1)->nullable();
            $table->string('condition_grade')->nullable();
            $table->string('material')->nullable();
            $table->string('color')->nullable();
            $table->string('size_label')->nullable();
            $table->json('actual_measurements')->nullable();
            $table->text('material_care')->nullable();
            $table->text('color_fade_notes')->nullable();
            $table->string('brand');
            $table->text('condition_notes')->nullable();
            $table->text('defects_visible')->nullable();
            $table->text('shipping_notes')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->timestamps();

            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
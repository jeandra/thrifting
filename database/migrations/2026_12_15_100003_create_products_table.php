<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->unsignedInteger('price');
            $table->unsignedInteger('compare_at_price')->nullable();
            $table->string('brand')->nullable();
            $table->string('size_label', 50)->nullable();
            $table->json('measurements')->nullable();
            $table->string('material')->nullable();
            $table->string('color')->nullable();
            $table->string('condition', 20);
            $table->text('defects')->nullable();
            $table->text('care_instructions')->nullable();
            $table->boolean('is_one_of_one')->default(true);
            $table->unsignedInteger('quantity')->default(1);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 500)->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['is_published', 'published_at']);
            $table->index('condition');
        });

        // unsignedInteger is not enforced on PostgreSQL, so keep the guarantee portable.
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_non_negative CHECK (price >= 0)');
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_quantity_non_negative CHECK (quantity >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

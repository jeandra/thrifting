<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ensure all critical tables exist before app starts
        // This helps with Railway deployments

        // Check and create if not exists
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('products')) {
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
        }

        if (!Schema::hasTable('product_images')) {
            Schema::create('product_images', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id');
                $table->text('path');
                $table->string('alt_text')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
                $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        // Don't drop tables on rollback for safety
    }
};

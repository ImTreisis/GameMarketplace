<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_sections', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('section_type', 40);
            $table->string('title');
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('item_limit')->default(8);
            $table->timestamps();
        });

        Schema::create('homepage_section_products', function (Blueprint $table) {
            $table->foreignId('homepage_section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->primary(['homepage_section_id', 'product_id']);
        });

        Schema::create('promotional_banners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homepage_section_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('headline');
            $table->string('subheading')->nullable();
            $table->string('image_url');
            $table->string('target_url')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotional_banners');
        Schema::dropIfExists('homepage_section_products');
        Schema::dropIfExists('homepage_sections');
    }
};

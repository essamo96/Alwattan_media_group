<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('media_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->enum('type', ['podcast', 'live', 'short_video', 'long_video']);
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('slug')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('media_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('media_categories')->cascadeOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->enum('source_type', ['upload', 'external'])->default('upload');
            $table->string('external_url')->nullable();
            $table->enum('media_type', ['video', 'audio'])->default('video');
            $table->string('raw_file_path')->nullable();
            $table->string('hls_playlist_path')->nullable();
            $table->string('encryption_key_path')->nullable();
            $table->string('thumbnail')->nullable();
            $table->unsignedInteger('duration')->nullable();
            $table->boolean('is_purchasable')->default(false);
            $table->decimal('price', 10, 2)->nullable();
            $table->integer('sort_order')->default(0);
            $table->enum('status', ['draft', 'processing', 'published', 'failed'])->default('draft');
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'status']);
            $table->index(['media_type', 'status']);
            $table->index('sort_order');
        });

        Schema::create('media_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_item_id')->constrained('media_items')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['media_item_id', 'tag_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('media_tag');
        Schema::dropIfExists('media_items');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('media_categories');
    }
};

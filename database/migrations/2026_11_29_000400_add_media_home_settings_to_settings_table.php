<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Site settings for digital media on the homepage:
 *  - media_encryption_enabled: AES-128 HLS encryption of uploaded media (on = current behaviour)
 *  - hero_video_mode: "click" (play only on the button) or "autoplay_muted"
 *  - podcast_section_*: the standalone "أصوات من غزة" podcast section
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'media_encryption_enabled')) {
                $table->boolean('media_encryption_enabled')->default(true);
            }
            if (!Schema::hasColumn('settings', 'hero_video_mode')) {
                $table->string('hero_video_mode', 20)->default('click');
            }
            if (!Schema::hasColumn('settings', 'podcast_section_enabled')) {
                $table->boolean('podcast_section_enabled')->default(true);
            }
            if (!Schema::hasColumn('settings', 'podcast_section_title_ar')) {
                $table->string('podcast_section_title_ar')->nullable()->default('أصوات من غزة');
            }
            if (!Schema::hasColumn('settings', 'podcast_section_title_en')) {
                $table->string('podcast_section_title_en')->nullable()->default('Voices from Gaza');
            }
            if (!Schema::hasColumn('settings', 'podcast_section_description_ar')) {
                $table->text('podcast_section_description_ar')->nullable();
            }
            if (!Schema::hasColumn('settings', 'podcast_section_description_en')) {
                $table->text('podcast_section_description_en')->nullable();
            }
            if (!Schema::hasColumn('settings', 'podcast_section_category_id')) {
                $table->unsignedBigInteger('podcast_section_category_id')->nullable();
            }
            if (!Schema::hasColumn('settings', 'podcast_section_limit')) {
                $table->unsignedTinyInteger('podcast_section_limit')->default(6);
            }
        });

        // the settings row is cached forever; drop it so the new columns are read
        Cache::forget('mysettings');
    }

    public function down()
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $columns = [
            'media_encryption_enabled', 'hero_video_mode', 'podcast_section_enabled',
            'podcast_section_title_ar', 'podcast_section_title_en',
            'podcast_section_description_ar', 'podcast_section_description_en',
            'podcast_section_category_id', 'podcast_section_limit',
        ];
        foreach ($columns as $column) {
            if (Schema::hasColumn('settings', $column)) {
                Schema::table('settings', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }

        Cache::forget('mysettings');
    }
};

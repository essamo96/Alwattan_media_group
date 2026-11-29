<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Look of the digital-media slides in the homepage hero:
 *  - hero_logo_*: the platform logo shown over the video player (on/off, position, size)
 *  - hero_typewriter_sound: typewriter sound while the description is typed
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'hero_logo_enabled')) {
                $table->boolean('hero_logo_enabled')->default(true);
            }
            if (!Schema::hasColumn('settings', 'hero_logo_position')) {
                $table->string('hero_logo_position', 20)->default('top-left');
            }
            if (!Schema::hasColumn('settings', 'hero_logo_size')) {
                $table->unsignedTinyInteger('hero_logo_size')->default(14);
            }
            if (!Schema::hasColumn('settings', 'hero_typewriter_sound')) {
                $table->boolean('hero_typewriter_sound')->default(true);
            }
        });

        Cache::forget('mysettings');
    }

    public function down()
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        foreach (['hero_logo_enabled', 'hero_logo_position', 'hero_logo_size', 'hero_typewriter_sound'] as $column) {
            if (Schema::hasColumn('settings', $column)) {
                Schema::table('settings', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }

        Cache::forget('mysettings');
    }
};

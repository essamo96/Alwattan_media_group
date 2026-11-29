<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets the admin pick digital-media videos for the homepage video slider
 * (shown before the existing hero slider), with its own order and subtitle.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('media_items')) {
            return;
        }

        $isFresh = !Schema::hasColumn('media_items', 'show_in_hero_slider');

        Schema::table('media_items', function (Blueprint $table) use ($isFresh) {
            if ($isFresh) {
                $table->boolean('show_in_hero_slider')->default(false)->after('sort_order');
            }
            if (!Schema::hasColumn('media_items', 'hero_sort_order')) {
                $table->integer('hero_sort_order')->default(0)->after('show_in_hero_slider');
            }
            if (!Schema::hasColumn('media_items', 'hero_subtitle_ar')) {
                $table->string('hero_subtitle_ar')->nullable()->after('hero_sort_order');
            }
            if (!Schema::hasColumn('media_items', 'hero_subtitle_en')) {
                $table->string('hero_subtitle_en')->nullable()->after('hero_subtitle_ar');
            }
        });

        if ($isFresh) {
            Schema::table('media_items', function (Blueprint $table) {
                $table->index(['show_in_hero_slider', 'status', 'hero_sort_order'], 'media_items_hero_slider_index');
            });
        }
    }

    public function down()
    {
        if (!Schema::hasTable('media_items')) {
            return;
        }

        if (Schema::hasColumn('media_items', 'show_in_hero_slider')) {
            Schema::table('media_items', function (Blueprint $table) {
                $table->dropIndex('media_items_hero_slider_index');
            });
        }

        foreach (['hero_subtitle_en', 'hero_subtitle_ar', 'hero_sort_order', 'show_in_hero_slider'] as $column) {
            if (Schema::hasColumn('media_items', $column)) {
                Schema::table('media_items', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};

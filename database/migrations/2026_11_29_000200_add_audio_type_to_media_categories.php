<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('media_categories') || DB::getDriverName() !== 'mysql') {
            return;
        }
        DB::statement("ALTER TABLE `media_categories` MODIFY `type` ENUM('podcast','audio','live','short_video','long_video') NOT NULL");
    }

    public function down()
    {
        if (!Schema::hasTable('media_categories') || DB::getDriverName() !== 'mysql') {
            return;
        }
        // an ENUM can't drop a value still in use: fold audio categories back into podcast first
        DB::table('media_categories')->where('type', 'audio')->update(['type' => 'podcast']);
        DB::statement("ALTER TABLE `media_categories` MODIFY `type` ENUM('podcast','live','short_video','long_video') NOT NULL");
    }
};

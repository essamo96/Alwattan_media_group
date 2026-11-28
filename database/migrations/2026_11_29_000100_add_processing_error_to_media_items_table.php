<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('media_items') && !Schema::hasColumn('media_items', 'processing_error')) {
            Schema::table('media_items', function (Blueprint $table) {
                $table->text('processing_error')->nullable()->after('status');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('media_items', 'processing_error')) {
            Schema::table('media_items', function (Blueprint $table) {
                $table->dropColumn('processing_error');
            });
        }
    }
};

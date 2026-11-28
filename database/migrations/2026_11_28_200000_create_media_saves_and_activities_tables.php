<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // «المحفوظات» — مستقلة عن «المفضلة»
        Schema::create('media_saves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('media_item_id')->constrained('media_items')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['member_id', 'media_item_id']);
        });

        // سجل تفاعلات الأعضاء للأدمن (تعليق، رد، مفضلة، حفظ، إعجاب بتعليق)
        Schema::create('media_activities', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->foreignId('media_item_id')->nullable()->constrained('media_items')->nullOnDelete();
            $table->foreignId('media_comment_id')->nullable()->constrained('media_comments')->nullOnDelete();
            $table->string('excerpt', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'created_at']);
            $table->index('read_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('media_activities');
        Schema::dropIfExists('media_saves');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id')->nullable();
            $table->string('group', 50);
            $table->string('key', 80);
            $table->longText('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->timestamps();

            $table->unique(['nursery_id', 'group', 'key'], 'app_settings_scope_uniq');
            $table->index(['group', 'key'], 'app_settings_group_key_idx');
            $table->foreign('nursery_id', 'app_settings_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('app_settings');
    }
};

